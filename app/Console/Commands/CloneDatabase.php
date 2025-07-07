<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloneDatabase extends Command
{
    protected $signature = 'db:clone {source} {target}';
    protected $description = 'Clone a database from source to target';

    public function handle()
    {
        $source = $this->argument('source');
        $target = $this->argument('target');

        try {
            // Debug: Show current database connection
            $this->info("Current database connection: " . DB::connection()->getDatabaseName());
            
            // Debug: List all views in source database
            $this->info("\nViews in source database ($source):");
            $sourceViews = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'VIEW'");
            foreach ($sourceViews as $view) {
                $this->info("- " . array_values((array) $view)[0]);
            }

            // Debug: List all views in target database
            $this->info("\nViews in target database ($target):");
            $targetViews = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'VIEW'");
            foreach ($targetViews as $view) {
                $this->info("- " . array_values((array) $view)[0]);
            }

            // Drop all views in the target database before cloning
            $this->info("\nDropping all views in target database ($target)...");
            foreach ($targetViews as $view) {
                $viewName = array_values((array) $view)[0];
                $this->info("Dropping view: $viewName");
                DB::statement("DROP VIEW IF EXISTS `$target`.`$viewName`");
            }

            // Get all tables and views from source database
            $sourceTables = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'BASE TABLE'");
            
            // Get all tables from target database
            $targetTables = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'BASE TABLE'");

            // Create target database if it doesn't exist
            DB::statement("CREATE DATABASE IF NOT EXISTS `$target`");
            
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

            // Clone only missing tables
            foreach ($sourceTableNames as $table) {
                if (in_array($table, $targetTableNames)) {
                    $this->info("Skipping existing table: $table");
                    continue;
                }
                $this->info("Cloning table: $table");
                DB::statement("CREATE TABLE `$target`.`$table` LIKE `$source`.`$table`");
                DB::statement("INSERT INTO `$target`.`$table` SELECT * FROM `$source`.`$table`");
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

            $this->info("Database clone completed successfully!");
            
        } catch (\Exception $e) {
            $this->error("Error cloning database: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
} 