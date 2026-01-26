<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloneDatabase extends Command
{
    protected $signature = 'db:clone {source} {target} {--update : Update existing tables (truncate and re-insert data)}';
    protected $description = 'Clone a database from source to target (tables, views, and routines)';

    public function handle()
    {
        $source = $this->argument('source');
        $target = $this->argument('target');
        $update = $this->option('update');

        try {
            // Debug: Show current database connection
            $this->info("Current database connection: " . DB::connection()->getDatabaseName());
            
            // Create target database if it doesn't exist
            DB::statement("CREATE DATABASE IF NOT EXISTS `$target`");
            
            // Get all tables, views, and routines from source database
            $sourceTables = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'BASE TABLE'");
            $sourceViews = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'VIEW'");
            
            // Get all tables and views from target database
            $targetTables = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'BASE TABLE'");
            $targetViews = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'VIEW'");
            
            // Get the table and view names
            $sourceTableNames = array_map(function($table) {
                return array_values((array) $table)[0];
            }, $sourceTables);
            $sourceViewNames = array_map(function($view) {
                return array_values((array) $view)[0];
            }, $sourceViews);
            $targetTableNames = array_map(function($table) {
                return array_values((array) $table)[0];
            }, $targetTables);

            $this->info("\nStarting database clone from $source to $target...");
            if ($update) {
                $this->info("Mode: UPDATE (existing tables will be truncated and re-populated)");
            } else {
                $this->info("Mode: CREATE ONLY (existing tables will be skipped)");
            }

            // Disable foreign key checks for the clone operation
            DB::statement("SET FOREIGN_KEY_CHECKS = 0");

            try {
                // Clone tables
                $this->info("\n=== Cloning Tables ===");
            foreach ($sourceTableNames as $table) {
                    $tableExists = in_array($table, $targetTableNames);
                    
                    if ($tableExists) {
                        if ($update) {
                            $this->info("Updating table: $table");
                            DB::statement("DROP TABLE IF EXISTS `$target`.`$table`");
                            DB::statement("CREATE TABLE `$target`.`$table` LIKE `$source`.`$table`");
                            DB::statement("INSERT INTO `$target`.`$table` SELECT * FROM `$source`.`$table`");
                        } else {
                    $this->info("Skipping existing table: $table");
                }
                    } else {
                $this->info("Cloning table: $table");
                        // Check if table actually exists (might not be in the list due to timing)
                        try {
                            $checkTable = DB::select("SHOW TABLES FROM `$target` LIKE '$table'");
                            if (!empty($checkTable)) {
                                // Table exists but wasn't in our list, update it
                                $this->warn("Table $table exists (not in initial list), updating...");
                                DB::statement("DROP TABLE IF EXISTS `$target`.`$table`");
                                DB::statement("CREATE TABLE `$target`.`$table` LIKE `$source`.`$table`");
                                DB::statement("INSERT INTO `$target`.`$table` SELECT * FROM `$source`.`$table`");
                            } else {
                                // Table doesn't exist, create it
                                DB::statement("CREATE TABLE `$target`.`$table` LIKE `$source`.`$table`");
                                DB::statement("INSERT INTO `$target`.`$table` SELECT * FROM `$source`.`$table`");
                            }
                        } catch (\Exception $e) {
                            // If CREATE fails because table exists, try updating instead
                            if (strpos($e->getMessage(), 'already exists') !== false) {
                                $this->warn("Table $table already exists, updating instead...");
                                DB::statement("DROP TABLE IF EXISTS `$target`.`$table`");
                DB::statement("CREATE TABLE `$target`.`$table` LIKE `$source`.`$table`");
                DB::statement("INSERT INTO `$target`.`$table` SELECT * FROM `$source`.`$table`");
                            } else {
                                throw $e;
                            }
                        }
                    }
                }
            } finally {
                // Re-enable foreign key checks
                DB::statement("SET FOREIGN_KEY_CHECKS = 1");
            }

            // Drop all views in the target database before cloning
            $this->info("\n=== Cloning Views ===");
            $this->info("Dropping existing views in target database...");
            foreach ($targetViews as $view) {
                $viewName = array_values((array) $view)[0];
                try {
                    DB::statement("DROP VIEW IF EXISTS `$target`.`$viewName`");
                } catch (\Exception $e) {
                    // Ignore errors when dropping views
                }
            }

            // Clone all views from source
            foreach ($sourceViewNames as $view) {
                try {
                    $this->info("Cloning view: $view");
                    $viewDef = DB::select("SHOW CREATE VIEW `$source`.`$view`")[0];
                    $createView = $viewDef->{'Create View'};
                    // Remove the DEFINER clause and any SQL SECURITY DEFINER
                    $createView = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createView);
                    $createView = str_replace('SQL SECURITY DEFINER', '', $createView);
                    $createView = str_replace("`$source`.", "`$target`.", $createView);
                    DB::statement($createView);
                } catch (\Exception $e) {
                    $this->error("Error cloning view $view: " . $e->getMessage());
                    continue;
                }
            }

            // Clone routines (functions and procedures)
            $this->info("\n=== Cloning Routines (Functions & Procedures) ===");
            $sourceRoutines = DB::select("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?", [$source]);
            
            // Drop existing routines in target database
            $targetRoutines = DB::select("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?", [$target]);
            foreach ($targetRoutines as $routine) {
                $routineName = $routine->ROUTINE_NAME;
                $routineType = $routine->ROUTINE_TYPE;
                try {
                    DB::statement("DROP $routineType IF EXISTS `$routineName`");
                } catch (\Exception $e) {
                    // Ignore errors
                }
            }

            // Clone routines from source
            foreach ($sourceRoutines as $routine) {
                try {
                    $routineName = $routine->ROUTINE_NAME;
                    $routineType = $routine->ROUTINE_TYPE;
                    $this->info("Cloning $routineType: $routineName");
                    
                    // Get the routine definition
                    $routineDef = DB::select("SHOW CREATE $routineType `$source`.`$routineName`")[0];
                    $defKey = "Create " . ucfirst(strtolower($routineType));
                    $createRoutine = $routineDef->$defKey ?? '';
                    
                    if (empty(trim($createRoutine))) {
                        $this->warn("Skipping $routineType $routineName: empty definition");
                        continue;
                    }
                    
                    // Remove DEFINER clause
                    $createRoutine = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createRoutine);
                    $createRoutine = str_replace('SQL SECURITY DEFINER', '', $createRoutine);
                    $createRoutine = str_replace("`$source`.", "`$target`.", $createRoutine);
                    
                    // Execute the create statement
                    DB::statement($createRoutine);
                } catch (\Exception $e) {
                    $this->error("Error cloning $routineType $routineName: " . $e->getMessage());
                    continue;
                }
            }

            $this->info("\n✓ Database clone completed successfully!");
            $this->info("  - Tables: " . count($sourceTableNames));
            $this->info("  - Views: " . count($sourceViewNames));
            $this->info("  - Routines: " . count($sourceRoutines));
            
        } catch (\Exception $e) {
            $this->error("Error cloning database: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
} 