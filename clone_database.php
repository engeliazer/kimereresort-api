<?php

/**
 * Script to clone database from source to target
 * Source: Local - kimere_hms
 * Target: www.mastermauzo.kimereresort.co.tz - mastermauzo
 * 
 * This script ensures nothing changes in the source database (read-only operations)
 */

// Increase memory limit
ini_set('memory_limit', '512M');

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

// Source database configuration (local)
$sourceHost = '127.0.0.1';
$sourcePort = '3306';
$sourceDatabase = 'kimere_hms';
$sourceUsername = 'root';
$sourcePassword = '';

// Target database configuration
$targetHost = 'www.mastermauzo.kimereresort.co.tz';
$targetPort = '3306';
$targetDatabase = 'mastermauzo';
$targetUsername = 'mastermauzo';
$targetPassword = 'MasterMauzo2025';

echo "=== Database Cloning Script ===\n";
echo "Source: $sourceHost:$sourcePort/$sourceDatabase\n";
echo "Target: $targetHost:$targetPort/$targetDatabase\n\n";

try {
    // Create PDO connection to source database
    echo "Connecting to source database...\n";
    $sourceDsn = "mysql:host=$sourceHost;port=$sourcePort;dbname=$sourceDatabase;charset=utf8mb4";
    $sourcePdo = new PDO($sourceDsn, $sourceUsername, $sourcePassword);
    $sourcePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Connected to source database\n\n";
    
    // Create PDO connection to target database
    echo "Connecting to target database...\n";
    $targetDsn = "mysql:host=$targetHost;port=$targetPort;charset=utf8mb4";
    $targetPdo = new PDO($targetDsn, $targetUsername, $targetPassword);
    $targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create target database if it doesn't exist
    echo "Creating target database if it doesn't exist...\n";
    $targetPdo->exec("CREATE DATABASE IF NOT EXISTS `$targetDatabase` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created/verified\n";
    
    // Connect to target database
    $targetPdo->exec("USE `$targetDatabase`");
    echo "✓ Connected to target database\n\n";
    
    // Get all tables, views, and routines from source database
    echo "Fetching objects from source database...\n";
    $sourceTables = $sourcePdo->query("SHOW FULL TABLES FROM `$sourceDatabase` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_ASSOC);
    $sourceViews = $sourcePdo->query("SHOW FULL TABLES FROM `$sourceDatabase` WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_ASSOC);
    $sourceRoutines = $sourcePdo->query("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = '$sourceDatabase'")->fetchAll(PDO::FETCH_ASSOC);
    
    $sourceTableNames = array_map(function($table) {
        return array_values($table)[0];
    }, $sourceTables);
    
    $sourceViewNames = array_map(function($view) {
        return array_values($view)[0];
    }, $sourceViews);
    
    echo "Found:\n";
    echo "  - Tables: " . count($sourceTableNames) . "\n";
    echo "  - Views: " . count($sourceViewNames) . "\n";
    echo "  - Routines: " . count($sourceRoutines) . "\n\n";
    
    // Disable foreign key checks on target
    $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Maximum rows to copy from each table (all tables limited to 100 rows for structure + sample data)
    $maxRowsPerTable = 100;
    
    // Get existing tables in target database
    $existingTables = $targetPdo->query("SHOW TABLES FROM `$targetDatabase`")->fetchAll(PDO::FETCH_COLUMN);
    
    // Clone tables
    echo "=== Cloning Tables ===\n";
    $tableCount = 0;
    $skippedCount = 0;
    foreach ($sourceTableNames as $table) {
        try {
            // Check if table already exists - skip silently
            if (in_array($table, $existingTables)) {
                $skippedCount++;
                continue;
            }
            
            echo "Cloning table: $table... ";
            
            // Get table structure from source
            $createTable = $sourcePdo->query("SHOW CREATE TABLE `$sourceDatabase`.`$table`")->fetch(PDO::FETCH_ASSOC);
            $createStatement = $createTable['Create Table'];
            
            // Replace source database name with target
            $createStatement = str_replace("`$sourceDatabase`.", "`$targetDatabase`.", $createStatement);
            
            // Create table - handle invalid default values
            try {
                $targetPdo->exec($createStatement);
            } catch (\Exception $e) {
                // If it's an invalid default value error, try to fix it
                if (strpos($e->getMessage(), 'Invalid default value') !== false) {
                    // Remove DEFAULT values that might be causing issues
                    $createStatement = preg_replace("/DEFAULT\s+'0000-00-00'/i", "DEFAULT NULL", $createStatement);
                    $createStatement = preg_replace("/DEFAULT\s+'0000-00-00 00:00:00'/i", "DEFAULT NULL", $createStatement);
                    $targetPdo->exec($createStatement);
                } else {
                    throw $e;
                }
            }
            
            // Copy data - limit to maxRowsPerTable for all tables
            $rowCount = 0;
            $chunkSize = 100;
            $offset = 0;
            
            // Get total count first
            $countResult = $sourcePdo->query("SELECT COUNT(*) as total FROM `$sourceDatabase`.`$table`")->fetch(PDO::FETCH_ASSOC);
            $totalRows = $countResult['total'];
            
            // Limit to maxRowsPerTable for all tables
            $rowsToCopy = min($totalRows, $maxRowsPerTable);
            
            if ($rowsToCopy > 0) {
                // Get column names from first row
                $sampleRow = $sourcePdo->query("SELECT * FROM `$sourceDatabase`.`$table` LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if (!empty($sampleRow)) {
                    $columns = array_keys($sampleRow);
                    $columnList = '`' . implode('`, `', $columns) . '`';
                    
                    // Prepare insert statement
                    $placeholders = '(' . str_repeat('?,', count($columns) - 1) . '?)';
                    $insertSql = "INSERT INTO `$targetDatabase`.`$table` ($columnList) VALUES $placeholders";
                    $stmt = $targetPdo->prepare($insertSql);
                    
                    // Process in chunks
                    while ($offset < $rowsToCopy) {
                        $limit = min($chunkSize, $rowsToCopy - $offset);
                        $rows = $sourcePdo->query("SELECT * FROM `$sourceDatabase`.`$table` LIMIT $limit OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (empty($rows)) {
                            break;
                        }
                        
                        foreach ($rows as $row) {
                            $values = array_values($row);
                            $stmt->execute($values);
                            $rowCount++;
                        }
                        
                        $offset += $chunkSize;
                    }
                }
            }
            
            $rowInfo = $totalRows > $maxRowsPerTable ? "$rowCount rows (limited from $totalRows)" : "$rowCount rows";
            echo "✓ ($rowInfo)\n";
            $tableCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . substr($e->getMessage(), 0, 100) . "\n";
            $skippedCount++;
            // Continue with next table
            continue;
        }
    }
    
    echo "\n✓ Cloned $tableCount tables\n";
    if ($skippedCount > 0) {
        echo "✓ Skipped $skippedCount tables (already exist in target)\n";
    }
    echo "\n";
    
    // Clone views
    echo "=== Cloning Views ===\n";
    $viewCount = 0;
    foreach ($sourceViewNames as $view) {
        try {
            $viewName = $view;
            echo "Cloning view: $viewName... ";
            
            // Get view definition from source
            $viewDef = $sourcePdo->query("SHOW CREATE VIEW `$sourceDatabase`.`$viewName`")->fetch(PDO::FETCH_ASSOC);
            $createView = $viewDef['Create View'];
            
            // Remove DEFINER clause
            $createView = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createView);
            $createView = str_replace('SQL SECURITY DEFINER', '', $createView);
            $createView = str_replace("`$sourceDatabase`.", "`$targetDatabase`.", $createView);
            
            // Drop view if exists
            $targetPdo->exec("DROP VIEW IF EXISTS `$targetDatabase`.`$viewName`");
            
            // Create view
            $targetPdo->exec($createView);
            
            echo "✓\n";
            $viewCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . substr($e->getMessage(), 0, 100) . "\n";
        }
    }
    
    echo "\n✓ Cloned $viewCount views\n\n";
    
    // Clone routines
    echo "=== Cloning Routines ===\n";
    $routineCount = 0;
    foreach ($sourceRoutines as $routine) {
        try {
            $routineName = $routine['ROUTINE_NAME'];
            $routineType = $routine['ROUTINE_TYPE'];
            
            echo "Cloning $routineType: $routineName... ";
            
            // Get routine definition from source
            $routineDef = $sourcePdo->query("SHOW CREATE $routineType `$sourceDatabase`.`$routineName`")->fetch(PDO::FETCH_ASSOC);
            $defKey = "Create " . ucfirst(strtolower($routineType));
            $createRoutine = $routineDef[$defKey] ?? '';
            
            if (empty(trim($createRoutine))) {
                echo "✗ Empty definition - skipped\n";
                continue;
            }
            
            // Remove DEFINER clause
            $createRoutine = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createRoutine);
            $createRoutine = str_replace('SQL SECURITY DEFINER', '', $createRoutine);
            $createRoutine = str_replace("`$sourceDatabase`.", "`$targetDatabase`.", $createRoutine);
            
            // Drop routine if exists
            $targetPdo->exec("DROP $routineType IF EXISTS `$routineName`");
            
            // Execute routine creation
            $targetPdo->exec($createRoutine);
            
            echo "✓\n";
            $routineCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . substr($e->getMessage(), 0, 100) . "\n";
        }
    }
    
    echo "\n✓ Cloned $routineCount routines\n\n";
    
    // Re-enable foreign key checks
    $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "=== Clone Complete ===\n";
    echo "✓ Tables: $tableCount cloned, $skippedCount skipped (already exist) / " . count($sourceTableNames) . " total\n";
    echo "✓ Views: $viewCount / " . count($sourceViewNames) . "\n";
    echo "✓ Routines: $routineCount / " . count($sourceRoutines) . "\n";
    echo "\n✓ Source database was not modified (read-only operations)\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
