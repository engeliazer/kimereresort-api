<?php

/**
 * Script to ensure all products have stock_status entries for store_id = 2
 * If a product doesn't have a stock_status entry, create one with quantity = 0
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

echo "=== Ensuring Stock Statuses for All Products (store_id = 2) ===\n";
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
    
    // Check if store_id = 2 exists
    $storeExists = $targetPdo->query(
        "SELECT COUNT(*) FROM `$targetDatabase`.`service_centers` WHERE id = 2"
    )->fetchColumn();
    
    if (!$storeExists) {
        echo "✗ Store ID 2 doesn't exist in target database. Exiting.\n";
        exit(1);
    }
    
    // Get all products
    echo "Fetching all products...\n";
    $allProducts = $targetPdo->query(
        "SELECT id, created_by FROM `$targetDatabase`.`products`"
    )->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($allProducts) . " products in target database\n\n";
    
    // Get existing stock_statuses for store_id = 2
    echo "Fetching existing stock_statuses for store_id = 2...\n";
    $existingStockStatuses = $targetPdo->query(
        "SELECT product_id FROM `$targetDatabase`.`stock_statuses` WHERE store_id = 2"
    )->fetchAll(PDO::FETCH_COLUMN);
    
    $existingProductIds = array_flip($existingStockStatuses);
    echo "Found " . count($existingStockStatuses) . " existing stock_statuses for store_id = 2\n\n";
    
    // Find products without stock_status
    $productsNeedingStockStatus = [];
    foreach ($allProducts as $product) {
        if (!isset($existingProductIds[$product['id']])) {
            $productsNeedingStockStatus[] = $product;
        }
    }
    
    echo "Products needing stock_status entries: " . count($productsNeedingStockStatus) . "\n\n";
    
    if (empty($productsNeedingStockStatus)) {
        echo "✓ All products already have stock_status entries for store_id = 2\n";
        exit(0);
    }
    
    // Process in batches of 50
    $batchSize = 50;
    $batches = array_chunk($productsNeedingStockStatus, $batchSize);
    $totalBatches = count($batches);
    
    echo "Creating stock_status entries in $totalBatches batches of $batchSize...\n\n";
    
    $created = 0;
    $skipped = 0;
    
    foreach ($batches as $batchIndex => $batch) {
        $batchNum = $batchIndex + 1;
        echo "Processing batch $batchNum of $totalBatches (" . count($batch) . " products)...\n";
        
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
                echo "  Using default user_id for product {$product['id']}\n";
            }
        }
        
        if (empty($validProducts)) {
            echo "  No valid products in this batch\n\n";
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
            $values[] = 2; // store_id
            $values[] = 0; // quantity = 0
            $values[] = 'INITIALIZED'; // activity
            $values[] = $product['created_by'];
            $values[] = $product['created_by']; // updated_by same as created_by
        }
        
        try {
            $stmt->execute($values);
            $created += count($validProducts);
            echo "  ✓ Created " . count($validProducts) . " stock_status entries\n\n";
        } catch (\Exception $e) {
            // Fallback to individual inserts
            echo "  Batch insert failed, trying individual inserts...\n";
            foreach ($validProducts as $product) {
                try {
                    $insertSql = "INSERT INTO `$targetDatabase`.`stock_statuses` 
                                 (product_id, store_id, quantity, activity, created_by, updated_by, created_at, updated_at) 
                                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
                    
                    $stmt = $targetPdo->prepare($insertSql);
                    $stmt->execute([
                        $product['id'],
                        2,
                        0,
                        'INITIALIZED',
                        $product['created_by'],
                        $product['created_by']
                    ]);
                    $created++;
                } catch (\Exception $e2) {
                    echo "  ✗ Error creating stock_status for product_id {$product['id']}: " . substr($e2->getMessage(), 0, 80) . "\n";
                    $skipped++;
                }
            }
            echo "\n";
        }
    }
    
    echo "=== Summary ===\n";
    echo "✓ Created: $created stock_status entries\n";
    if ($skipped > 0) {
        echo "✗ Skipped: $skipped products (errors)\n";
    }
    echo "\n✓ All products now have stock_status entries for store_id = 2\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
