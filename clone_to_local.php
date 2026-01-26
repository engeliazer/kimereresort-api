<?php

/**
 * Script to clone goldendish_hms database to local kimere_hms database
 * This script handles the connection to local database separately
 */

// Increase memory limit
ini_set('memory_limit', '512M');

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

$source = 'goldendish_hms';
$target = 'kimere_hms';

echo "=== Cloning Database to Local ===\n";
echo "Source: $source (remote)\n";
echo "Target: $target (local)\n\n";

// Get local database credentials
// You may need to adjust these based on your local MySQL setup
$localHost = env('DB_LOCAL_HOST', '127.0.0.1');
$localPort = env('DB_LOCAL_PORT', '3306');
$localUser = env('DB_LOCAL_USERNAME', 'root');
$localPassword = env('DB_LOCAL_PASSWORD', '');

echo "Local DB Config:\n";
echo "  Host: $localHost\n";
echo "  Port: $localPort\n";
echo "  User: $localUser\n";
echo "  Database: $target\n\n";

try {
    // Create a PDO connection to local database
    $localDsn = "mysql:host=$localHost;port=$localPort;charset=utf8mb4";
    $localPdo = new PDO($localDsn, $localUser, $localPassword);
    $localPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create target database if it doesn't exist
    echo "Creating target database if it doesn't exist...\n";
    $localPdo->exec("CREATE DATABASE IF NOT EXISTS `$target` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created/verified\n\n";
    
    // Connect to local database
    $localPdo->exec("USE `$target`");
    
    // Get all tables, views, and routines from source database (using remote connection)
    echo "Fetching objects from source database...\n";
    $sourceTables = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'BASE TABLE'");
    $sourceViews = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'VIEW'");
    $sourceRoutines = DB::select("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?", [$source]);
    
    $sourceTableNames = array_map(function($table) {
        return array_values((array) $table)[0];
    }, $sourceTables);
    
    $sourceViewNames = array_map(function($view) {
        return array_values((array) $view)[0];
    }, $sourceViews);
    
    echo "Found:\n";
    echo "  - Tables: " . count($sourceTableNames) . "\n";
    echo "  - Views: " . count($sourceViewNames) . "\n";
    echo "  - Routines: " . count($sourceRoutines) . "\n\n";
    
    // Disable foreign key checks
    $localPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Get already cloned tables
    $existingTables = $localPdo->query("SHOW TABLES FROM `$target`")->fetchAll(PDO::FETCH_COLUMN);
    echo "Found " . count($existingTables) . " existing tables in target database\n";
    
    // Find where to start (after stock_verifications)
    $startAfterTable = 'stock_verifications';
    $startIndex = 0;
    if (in_array($startAfterTable, $sourceTableNames)) {
        $startIndex = array_search($startAfterTable, $sourceTableNames) + 1;
        echo "Will start cloning from after table: $startAfterTable (index: $startIndex)\n";
    } else {
        echo "Will skip existing tables and continue with remaining ones...\n";
    }
    echo "\n";
    
    // Clone tables
    echo "=== Cloning Tables ===\n";
    $tableCount = 0;
    $skippedCount = 0;
    $processedCount = 0;
    foreach ($sourceTableNames as $index => $table) {
        try {
            // Skip tables before the start index
            if ($index < $startIndex) {
                $skippedCount++;
                continue;
            }
            
            // Skip if table already exists
            if (in_array($table, $existingTables)) {
                echo "Skipping existing table: $table\n";
                $skippedCount++;
                continue;
            }
            
            $processedCount++;
            
            echo "Cloning table: $table... ";
            
            // Get table structure from source
            $createTable = DB::select("SHOW CREATE TABLE `$source`.`$table`")[0];
            $createStatement = $createTable->{'Create Table'};
            
            // Replace source database name with target
            $createStatement = str_replace("`$source`.", "`$target`.", $createStatement);
            
            // Create table - handle invalid default values
            try {
                $localPdo->exec($createStatement);
            } catch (\Exception $e) {
                // If it's an invalid default value error, try to fix it
                if (strpos($e->getMessage(), 'Invalid default value') !== false) {
                    // Remove DEFAULT values that might be causing issues
                    $createStatement = preg_replace("/DEFAULT\s+'0000-00-00'/i", "DEFAULT NULL", $createStatement);
                    $createStatement = preg_replace("/DEFAULT\s+'0000-00-00 00:00:00'/i", "DEFAULT NULL", $createStatement);
                    $localPdo->exec($createStatement);
                } else {
                    throw $e;
                }
            }
            
            // Copy data in chunks to avoid memory issues
            $rowCount = 0;
            $chunkSize = 1000;
            $offset = 0;
            
            // Get total count first
            $countResult = DB::select("SELECT COUNT(*) as total FROM `$source`.`$table`");
            $totalRows = $countResult[0]->total;
            
            if ($totalRows > 0) {
                // Get column names from first row
                $sampleRow = DB::select("SELECT * FROM `$source`.`$table` LIMIT 1");
                if (!empty($sampleRow)) {
                    $firstRow = (array) $sampleRow[0];
                    $columns = array_keys($firstRow);
                    $columnList = '`' . implode('`, `', $columns) . '`';
                    
                    // Prepare insert statement
                    $placeholders = '(' . str_repeat('?,', count($columns) - 1) . '?)';
                    $insertSql = "INSERT INTO `$target`.`$table` ($columnList) VALUES $placeholders";
                    $stmt = $localPdo->prepare($insertSql);
                    
                    // Process in chunks
                    while ($offset < $totalRows) {
                        $rows = DB::select("SELECT * FROM `$source`.`$table` LIMIT $chunkSize OFFSET $offset");
                        
                        if (empty($rows)) {
                            break;
                        }
                        
                        foreach ($rows as $row) {
                            $values = array_values((array) $row);
                            $stmt->execute($values);
                            $rowCount++;
                        }
                        
                        $offset += $chunkSize;
                        
                        // Show progress for large tables
                        if ($totalRows > 10000 && $offset % 10000 == 0) {
                            echo "  Progress: $rowCount / $totalRows rows...\n";
                        }
                    }
                }
            }
            
            echo "✓ ($rowCount rows)\n";
            $tableCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . substr($e->getMessage(), 0, 100) . "\n";
            // Continue with next table
            continue;
        }
    }
    
    echo "\n✓ Cloned $tableCount new tables\n";
    echo "✓ Skipped $skippedCount tables (before start point or already existing)\n";
    echo "✓ Processed $processedCount tables from start point\n\n";
    
    // Clone views
    echo "=== Cloning Views ===\n";
    $viewCount = 0;
    foreach ($sourceViewNames as $view) {
        try {
            echo "Cloning view: $view... ";
            
            // Get view definition from source
            $viewDef = DB::select("SHOW CREATE VIEW `$source`.`$view`")[0];
            $createView = $viewDef->{'Create View'};
            
            // Remove DEFINER clause
            $createView = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createView);
            $createView = str_replace('SQL SECURITY DEFINER', '', $createView);
            $createView = str_replace("`$source`.", "`$target`.", $createView);
            
            // Drop view if exists
            $localPdo->exec("DROP VIEW IF EXISTS `$target`.`$view`");
            
            // Create view
            $localPdo->exec($createView);
            
            echo "✓\n";
            $viewCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n✓ Cloned $viewCount views\n\n";
    
    // Clone routines
    echo "=== Cloning Routines ===\n";
    $routineCount = 0;
    foreach ($sourceRoutines as $routine) {
        try {
            $routineName = $routine->ROUTINE_NAME;
            $routineType = $routine->ROUTINE_TYPE;
            
            echo "Cloning $routineType: $routineName... ";
            
            // Get routine definition from source
            $routineDef = DB::select("SHOW CREATE $routineType `$source`.`$routineName`")[0];
            $defKey = "Create " . ucfirst(strtolower($routineType));
            $createRoutine = $routineDef->$defKey ?? '';
            
            if (empty(trim($createRoutine))) {
                echo "✗ Empty definition - skipped\n";
                continue;
            }
            
            // Remove DEFINER clause
            $createRoutine = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/', '', $createRoutine);
            $createRoutine = str_replace('SQL SECURITY DEFINER', '', $createRoutine);
            $createRoutine = str_replace("`$source`.", "`$target`.", $createRoutine);
            
            // Drop routine if exists
            $localPdo->exec("DROP $routineType IF EXISTS `$routineName`");
            
            // For procedures/functions, we need to handle DELIMITER
            // Since PDO doesn't support DELIMITER, we'll try executing directly
            // This works if the procedure body doesn't have syntax issues
            $localPdo->exec($createRoutine);
            
            echo "✓\n";
            $routineCount++;
        } catch (\Exception $e) {
            echo "✗ Error: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n✓ Cloned $routineCount routines\n\n";
    
    // Re-enable foreign key checks
    $localPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "=== Clone Complete ===\n";
    echo "✓ Tables: $tableCount / " . count($sourceTableNames) . "\n";
    echo "✓ Views: $viewCount / " . count($sourceViewNames) . "\n";
    echo "✓ Routines: $routineCount / " . count($sourceRoutines) . "\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

