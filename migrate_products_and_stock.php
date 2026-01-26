<?php

/**
 * Script to migrate products and stock_statuses from source to target database
 * Source: Local - kimere_hms
 * Target: www.mastermauzo.kimereresort.co.tz - mastermauzo
 * 
 * This script:
 * 1. Migrates products that exist in source but not in target
 * 2. Migrates stock_statuses where store_id = 2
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
$targetHost = '138.68.27.65';
$targetPort = '3306';
$targetDatabase = 'mastermauzo';
$targetUsername = 'mastermauzo';
$targetPassword = 'MasterMauzo2025';

echo "=== Products and Stock Statuses Migration Script ===\n";
echo "Source: $sourceHost:$sourcePort/$sourceDatabase\n";
echo "Target: $targetHost:$targetPort/$targetDatabase\n\n";

try {
    // Create PDO connection to source database
    echo "Connecting to source database...\n";
    $sourceDsn = "mysql:host=$sourceHost;port=$sourcePort;dbname=$sourceDatabase;charset=utf8mb4";
    $sourcePdo = new PDO($sourceDsn, $sourceUsername, $sourcePassword);
    $sourcePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Connected to source database\n\n";
    
    // Create PDO connection to target database (same method as clone_database.php)
    echo "Connecting to target database...\n";
    $targetDsn = "mysql:host=$targetHost;port=$targetPort;charset=utf8mb4";
    $targetPdo = new PDO($targetDsn, $targetUsername, $targetPassword);
    $targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Connect to target database
    $targetPdo->exec("USE `$targetDatabase`");
    echo "✓ Connected to target database\n\n";
    
    // ============================================
    // MIGRATE PRODUCTS
    // ============================================
    echo "=== Migrating Products ===\n";
    
    // Get all product IDs from target database
    $targetProductIds = $targetPdo->query("SELECT id FROM `$targetDatabase`.`products`")->fetchAll(PDO::FETCH_COLUMN);
    $targetProductIdsSet = array_flip($targetProductIds);
    
    echo "Found " . count($targetProductIds) . " products in target database\n";
    
    // Get all products from source database
    $sourceProducts = $sourcePdo->query("SELECT * FROM `$sourceDatabase`.`products`")->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($sourceProducts) . " products in source database\n\n";
    
    $productsToMigrate = [];
    foreach ($sourceProducts as $product) {
        // Check if product exists in target (by ID)
        if (!isset($targetProductIdsSet[$product['id']])) {
            $productsToMigrate[] = $product;
        }
    }
    
    echo "Products to migrate: " . count($productsToMigrate) . "\n\n";
    
    $migratedProducts = 0;
    $skippedProducts = 0;
    $productIdMapping = []; // Map old product_id to new product_id if IDs conflict
    
    // Process products in batches of 50
    $batchSize = 50;
    $batches = array_chunk($productsToMigrate, $batchSize);
    $totalBatches = count($batches);
    
    echo "Processing " . count($productsToMigrate) . " products in $totalBatches batches of $batchSize...\n\n";
    
    foreach ($batches as $batchIndex => $batch) {
        $batchNum = $batchIndex + 1;
        echo "Processing batch $batchNum of $totalBatches (" . count($batch) . " products)...\n";
        
        // Pre-fetch all foreign key IDs to validate in bulk
        $categoryIds = array_unique(array_column($batch, 'category_id'));
        $storeIds = array_unique(array_column($batch, 'store_id'));
        $measureIds = array_unique(array_column($batch, 'measure_id'));
        $userIds = array_unique(array_merge(
            array_column($batch, 'created_by'),
            array_filter(array_column($batch, 'updated_by'))
        ));
        
        // Check foreign keys in bulk
        $validCategories = $targetPdo->query("SELECT id FROM `$targetDatabase`.`product_categories` WHERE id IN (" . implode(',', $categoryIds) . ")")->fetchAll(PDO::FETCH_COLUMN);
        $validStores = $targetPdo->query("SELECT id FROM `$targetDatabase`.`service_centers` WHERE id IN (" . implode(',', $storeIds) . ")")->fetchAll(PDO::FETCH_COLUMN);
        $validMeasures = $targetPdo->query("SELECT id FROM `$targetDatabase`.`unit_of_measures` WHERE id IN (" . implode(',', $measureIds) . ")")->fetchAll(PDO::FETCH_COLUMN);
        $validUsers = $targetPdo->query("SELECT id FROM `$targetDatabase`.`users` WHERE id IN (" . implode(',', $userIds) . ")")->fetchAll(PDO::FETCH_COLUMN);
        
        $validCategoriesSet = array_flip($validCategories);
        $validStoresSet = array_flip($validStores);
        $validMeasuresSet = array_flip($validMeasures);
        $validUsersSet = array_flip($validUsers);
        
        // Filter valid products
        $validProducts = [];
        foreach ($batch as $product) {
            if (isset($validCategoriesSet[$product['category_id']]) && 
                isset($validStoresSet[$product['store_id']]) && 
                isset($validMeasuresSet[$product['measure_id']]) && 
                isset($validUsersSet[$product['created_by']])) {
                
                // Check updated_by if not null
                if ($product['updated_by'] !== null && !isset($validUsersSet[$product['updated_by']])) {
                    $product['updated_by'] = null;
                }
                
                $validProducts[] = $product;
            } else {
                echo "  Skipping product ID {$product['id']} ({$product['name']}) - missing foreign key references\n";
                $skippedProducts++;
            }
        }
        
        if (empty($validProducts)) {
            echo "  No valid products in this batch\n\n";
            continue;
        }
        
        // Prepare batch insert
        $columns = array_keys($validProducts[0]);
        $columnList = '`' . implode('`, `', $columns) . '`';
        $placeholders = '(' . str_repeat('?,', count($columns) - 1) . '?)';
        $allPlaceholders = str_repeat($placeholders . ',', count($validProducts) - 1) . $placeholders;
        
        $insertSql = "INSERT INTO `$targetDatabase`.`products` ($columnList) VALUES $allPlaceholders";
        $stmt = $targetPdo->prepare($insertSql);
        
        // Bind all values
        $values = [];
        foreach ($validProducts as $product) {
            foreach ($columns as $col) {
                $values[] = $product[$col];
            }
        }
        
        try {
            $stmt->execute($values);
            $firstInsertId = $targetPdo->lastInsertId();
            
            // Get all inserted IDs
            $insertedIds = [];
            for ($i = 0; $i < count($validProducts); $i++) {
                $insertedIds[] = $firstInsertId + $i;
            }
            
            // Report success
            foreach ($validProducts as $index => $product) {
                $newProductId = $insertedIds[$index];
                if ($newProductId != $product['id']) {
                    $productIdMapping[$product['id']] = $newProductId;
                }
                echo "  ✓ Migrated: {$product['name']} (ID: {$product['id']})\n";
                $migratedProducts++;
            }
            
        } catch (\Exception $e) {
            // If batch insert fails, try individual inserts
            echo "  Batch insert failed, trying individual inserts...\n";
            foreach ($validProducts as $product) {
                try {
                    $columns = array_keys($product);
                    $placeholders = ':' . implode(', :', $columns);
                    $columnList = '`' . implode('`, `', $columns) . '`';
                    
                    $insertSql = "INSERT INTO `$targetDatabase`.`products` ($columnList) VALUES ($placeholders)";
                    $stmt = $targetPdo->prepare($insertSql);
                    
                    foreach ($product as $key => $value) {
                        $stmt->bindValue(':' . $key, $value);
                    }
                    
                    $stmt->execute();
                    $newProductId = $targetPdo->lastInsertId();
                    
                    if ($newProductId != $product['id']) {
                        $productIdMapping[$product['id']] = $newProductId;
                    }
                    
                    echo "  ✓ Migrated: {$product['name']} (ID: {$product['id']})\n";
                    $migratedProducts++;
                } catch (\Exception $e2) {
                    echo "  ✗ Error migrating product ID {$product['id']}: " . substr($e2->getMessage(), 0, 80) . "\n";
                    $skippedProducts++;
                }
            }
        }
        
        echo "\n";
    }
    
    echo "\n✓ Migrated $migratedProducts products\n";
    if ($skippedProducts > 0) {
        echo "✓ Skipped $skippedProducts products (missing dependencies or errors)\n";
    }
    echo "\n";
    
    // ============================================
    // MIGRATE STOCK_STATUSES (store_id = 2)
    // ============================================
    echo "=== Migrating Stock Statuses (store_id = 2) ===\n";
    
    // Get stock_statuses from source where store_id = 2
    $sourceStockStatuses = $sourcePdo->query(
        "SELECT * FROM `$sourceDatabase`.`stock_statuses` WHERE store_id = 2"
    )->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($sourceStockStatuses) . " stock_statuses with store_id = 2 in source database\n\n";
    
    $migratedStockStatuses = 0;
    $skippedStockStatuses = 0;
    $updatedStockStatuses = 0;
    
    // Check if store_id = 2 exists in target (once)
    $storeExists = $targetPdo->query(
        "SELECT COUNT(*) FROM `$targetDatabase`.`service_centers` WHERE id = 2"
    )->fetchColumn();
    
    if (!$storeExists) {
        echo "✗ Store ID 2 doesn't exist in target database. Skipping all stock_statuses.\n\n";
    } else {
        // Process stock_statuses in batches of 50
        $batchSize = 50;
        $batches = array_chunk($sourceStockStatuses, $batchSize);
        $totalBatches = count($batches);
        
        echo "Processing " . count($sourceStockStatuses) . " stock_statuses in $totalBatches batches of $batchSize...\n\n";
        
        foreach ($batches as $batchIndex => $batch) {
            $batchNum = $batchIndex + 1;
            echo "Processing batch $batchNum of $totalBatches (" . count($batch) . " stock_statuses)...\n";
            
            // Map product IDs
            $productIds = [];
            foreach ($batch as $stockStatus) {
                $productId = $stockStatus['product_id'];
                if (isset($productIdMapping[$productId])) {
                    $productId = $productIdMapping[$productId];
                }
                $productIds[] = $productId;
            }
            
            // Check which products exist in bulk
            $uniqueProductIds = array_unique($productIds);
            $existingProducts = $targetPdo->query(
                "SELECT id FROM `$targetDatabase`.`products` WHERE id IN (" . implode(',', $uniqueProductIds) . ")"
            )->fetchAll(PDO::FETCH_COLUMN);
            $existingProductsSet = array_flip($existingProducts);
            
            // Check which stock_statuses already exist
            $existingStockStatuses = $targetPdo->query(
                "SELECT product_id, id FROM `$targetDatabase`.`stock_statuses` 
                 WHERE product_id IN (" . implode(',', $uniqueProductIds) . ") AND store_id = 2"
            )->fetchAll(PDO::FETCH_KEY_PAIR);
            
            // Get user IDs to validate
            $userIds = array_unique(array_merge(
                array_column($batch, 'created_by'),
                array_filter(array_column($batch, 'updated_by'))
            ));
            $validUsers = $targetPdo->query(
                "SELECT id FROM `$targetDatabase`.`users` WHERE id IN (" . implode(',', $userIds) . ")"
            )->fetchAll(PDO::FETCH_COLUMN);
            $validUsersSet = array_flip($validUsers);
            
            // Separate into inserts and updates
            $toInsert = [];
            $toUpdate = [];
            
            foreach ($batch as $index => $stockStatus) {
                $productId = $productIds[$index];
                
                // Check if product exists
                if (!isset($existingProductsSet[$productId])) {
                    echo "  Skipping stock_status for product_id {$stockStatus['product_id']} - product doesn't exist\n";
                    $skippedStockStatuses++;
                    continue;
                }
                
                // Check if user exists
                if (!isset($validUsersSet[$stockStatus['created_by']])) {
                    echo "  Skipping stock_status - created_by user doesn't exist\n";
                    $skippedStockStatuses++;
                    continue;
                }
                
                // Check updated_by
                if ($stockStatus['updated_by'] !== null && !isset($validUsersSet[$stockStatus['updated_by']])) {
                    $stockStatus['updated_by'] = null;
                }
                
                // Check if already exists
                if (isset($existingStockStatuses[$productId])) {
                    $toUpdate[] = [
                        'id' => $existingStockStatuses[$productId],
                        'data' => $stockStatus
                    ];
                } else {
                    $toInsert[] = [
                        'product_id' => $productId,
                        'data' => $stockStatus
                    ];
                }
            }
            
            // Batch update existing records
            if (!empty($toUpdate)) {
                foreach ($toUpdate as $item) {
                    try {
                        $updateSql = "UPDATE `$targetDatabase`.`stock_statuses` 
                                     SET quantity = :quantity,
                                         activity = :activity,
                                         updated_by = :updated_by,
                                         updated_at = :updated_at
                                     WHERE id = {$item['id']}";
                        
                        $stmt = $targetPdo->prepare($updateSql);
                        $stmt->bindValue(':quantity', $item['data']['quantity']);
                        $stmt->bindValue(':activity', $item['data']['activity']);
                        $stmt->bindValue(':updated_by', $item['data']['updated_by']);
                        $stmt->bindValue(':updated_at', $item['data']['updated_at']);
                        $stmt->execute();
                        
                        $updatedStockStatuses++;
                    } catch (\Exception $e) {
                        echo "  ✗ Error updating stock_status: " . substr($e->getMessage(), 0, 80) . "\n";
                        $skippedStockStatuses++;
                    }
                }
                echo "  ✓ Updated " . count($toUpdate) . " stock_statuses\n";
            }
            
            // Batch insert new records
            if (!empty($toInsert)) {
                $placeholders = '(?, ?, ?, ?, ?, ?, ?, ?)';
                $allPlaceholders = str_repeat($placeholders . ',', count($toInsert) - 1) . $placeholders;
                
                $insertSql = "INSERT INTO `$targetDatabase`.`stock_statuses` 
                             (product_id, store_id, quantity, activity, created_by, updated_by, created_at, updated_at) 
                             VALUES $allPlaceholders";
                
                $stmt = $targetPdo->prepare($insertSql);
                
                $values = [];
                foreach ($toInsert as $item) {
                    $values[] = $item['product_id'];
                    $values[] = 2; // store_id
                    $values[] = $item['data']['quantity'];
                    $values[] = $item['data']['activity'];
                    $values[] = $item['data']['created_by'];
                    $values[] = $item['data']['updated_by'];
                    $values[] = $item['data']['created_at'];
                    $values[] = $item['data']['updated_at'];
                }
                
                try {
                    $stmt->execute($values);
                    $migratedStockStatuses += count($toInsert);
                    echo "  ✓ Inserted " . count($toInsert) . " stock_statuses\n";
                } catch (\Exception $e) {
                    // Fallback to individual inserts
                    echo "  Batch insert failed, trying individual inserts...\n";
                    foreach ($toInsert as $item) {
                        try {
                            $insertSql = "INSERT INTO `$targetDatabase`.`stock_statuses` 
                                         (product_id, store_id, quantity, activity, created_by, updated_by, created_at, updated_at) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                            
                            $stmt = $targetPdo->prepare($insertSql);
                            $stmt->execute([
                                $item['product_id'],
                                2,
                                $item['data']['quantity'],
                                $item['data']['activity'],
                                $item['data']['created_by'],
                                $item['data']['updated_by'],
                                $item['data']['created_at'],
                                $item['data']['updated_at']
                            ]);
                            $migratedStockStatuses++;
                        } catch (\Exception $e2) {
                            echo "  ✗ Error: " . substr($e2->getMessage(), 0, 80) . "\n";
                            $skippedStockStatuses++;
                        }
                    }
                }
            }
            
            echo "\n";
        }
    }
    
    echo "\n=== Migration Summary ===\n";
    echo "Products:\n";
    echo "  - Migrated: $migratedProducts\n";
    echo "  - Skipped: $skippedProducts\n";
    echo "\nStock Statuses (store_id = 2):\n";
    echo "  - Migrated: $migratedStockStatuses\n";
    echo "  - Updated: $updatedStockStatuses\n";
    echo "  - Skipped: $skippedStockStatuses\n";
    echo "\n✓ Source database was not modified (read-only operations)\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
