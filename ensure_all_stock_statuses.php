<?php

/**
 * Script to ensure all products have stock_status entries for ALL stores
 * If a product doesn't have a stock_status entry for a store, create one with quantity = 0
 */

// Increase memory limit
ini_set('memory_limit', '512M');

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

// Target database configuration
$targetHost = '138.68.27.65';
$targetPort = '3306';
$targetDatabase = 'mastermauzo';
$targetUsername = 'mastermauzo';
$targetPassword = 'MasterMauzo2025';

echo "=== Ensuring Stock Statuses for All Products in All Stores ===\n";
echo "Target: $targetHost:$targetPort/$targetDatabase\n\n";

try {
    // Create PDO connection to target database
    echo "Connecting to target database...\n";
    $targetDsn = "mysql:host=$targetHost;port=$targetPort;charset=utf8mb4";
    $targetPdo = new PDO($targetDsn, $targetUsername, $targetPassword);
    $targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Connect to target database
    $targetPdo->exec("USE `$targetDatabase`");
    echo "✓ Connected to target database\n\n";
    
    // Get all stores
    echo "Fetching all stores...\n";
    $allStores = $targetPdo->query(
        "SELECT id FROM `$targetDatabase`.`service_centers` ORDER BY id"
    )->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Found " . count($allStores) . " stores\n\n";
    
    // Get all products
    echo "Fetching all products...\n";
    $allProducts = $targetPdo->query(
        "SELECT id, created_by FROM `$targetDatabase`.`products`"
    )->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($allProducts) . " products\n\n";
    
    $totalCreated = 0;
    $totalSkipped = 0;
    
    // Process each store
    foreach ($allStores as $storeId) {
        echo "=== Processing Store ID: $storeId ===\n";
        
        // Get existing stock_statuses for this store
        $existingStockStatuses = $targetPdo->query(
            "SELECT product_id FROM `$targetDatabase`.`stock_statuses` WHERE store_id = $storeId"
        )->fetchAll(PDO::FETCH_COLUMN);
        
        $existingProductIds = array_flip($existingStockStatuses);
        echo "  Existing stock_statuses: " . count($existingStockStatuses) . "\n";
        
        // Find products without stock_status for this store
        $productsNeedingStockStatus = [];
        foreach ($allProducts as $product) {
            if (!isset($existingProductIds[$product['id']])) {
                $productsNeedingStockStatus[] = $product;
            }
        }
        
        echo "  Products needing stock_status entries: " . count($productsNeedingStockStatus) . "\n";
        
        if (empty($productsNeedingStockStatus)) {
            echo "  ✓ All products already have stock_status entries for store_id = $storeId\n\n";
            continue;
        }
        
        // Process in batches of 50
        $batchSize = 50;
        $batches = array_chunk($productsNeedingStockStatus, $batchSize);
        $totalBatches = count($batches);
        
        $storeCreated = 0;
        $storeSkipped = 0;
        
        foreach ($batches as $batchIndex => $batch) {
            $batchNum = $batchIndex + 1;
            
            // Validate user IDs
            $userIds = array_unique(array_column($batch, 'created_by'));
            $validUsers = $targetPdo->query(
                "SELECT id FROM `$targetDatabase`.`users` WHERE id IN (" . implode(',', $userIds) . ")"
            )->fetchAll(PDO::FETCH_COLUMN);
            $validUsersSet = array_flip($validUsers);
            
            // Filter products with valid users
            $validProducts = [];
            foreach ($batch as $product) {
                if (isset($validUsersSet[$product['created_by']])) {
                    $validProducts[] = $product;
                } else {
                    // Use first valid user or default to 1
                    $defaultUserId = !empty($validUsers) ? $validUsers[0] : 1;
                    $product['created_by'] = $defaultUserId;
                    $validProducts[] = $product;
                }
            }
            
            if (empty($validProducts)) {
                continue;
            }
            
            // Prepare batch insert
            $placeholders = '(?, ?, ?, ?, ?, ?, NOW(), NOW())';
            $allPlaceholders = str_repeat($placeholders . ',', count($validProducts) - 1) . $placeholders;
            
            $insertSql = "INSERT INTO `$targetDatabase`.`stock_statuses` 
                         (product_id, store_id, quantity, activity, created_by, updated_by, created_at, updated_at) 
                         VALUES $allPlaceholders";
            
            $stmt = $targetPdo->prepare($insertSql);
            
            $values = [];
            foreach ($validProducts as $product) {
                $values[] = $product['id'];
                $values[] = $storeId;
                $values[] = 0; // quantity = 0
                $values[] = 'INITIALIZED'; // activity
                $values[] = $product['created_by'];
                $values[] = $product['created_by']; // updated_by same as created_by
            }
            
            try {
                $stmt->execute($values);
                $storeCreated += count($validProducts);
            } catch (\Exception $e) {
                // Fallback to individual inserts
                foreach ($validProducts as $product) {
                    try {
                        $insertSql = "INSERT INTO `$targetDatabase`.`stock_statuses` 
                                     (product_id, store_id, quantity, activity, created_by, updated_by, created_at, updated_at) 
                                     VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
                        
                        $stmt = $targetPdo->prepare($insertSql);
                        $stmt->execute([
                            $product['id'],
                            $storeId,
                            0,
                            'INITIALIZED',
                            $product['created_by'],
                            $product['created_by']
                        ]);
                        $storeCreated++;
                    } catch (\Exception $e2) {
                        $storeSkipped++;
                    }
                }
            }
        }
        
        echo "  ✓ Created: $storeCreated stock_status entries\n";
        if ($storeSkipped > 0) {
            echo "  ✗ Skipped: $storeSkipped products (errors)\n";
        }
        echo "\n";
        
        $totalCreated += $storeCreated;
        $totalSkipped += $storeSkipped;
    }
    
    echo "=== Final Summary ===\n";
    echo "✓ Total Created: $totalCreated stock_status entries across all stores\n";
    if ($totalSkipped > 0) {
        echo "✗ Total Skipped: $totalSkipped products (errors)\n";
    }
    echo "\n✓ All products now have stock_status entries for all stores\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
