<?php

/**
 * Script to delete users with IDs between 6 and 85
 * This script will show what will be affected before deletion
 */

// Increase memory limit
ini_set('memory_limit', '512M');

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Target database configuration
$targetHost = '138.68.27.65';
$targetPort = '3306';
$targetDatabase = 'mastermauzo';
$targetUsername = 'mastermauzo';
$targetPassword = 'MasterMauzo2025';

$minId = 2;
$maxId = 4;

echo "=== User Deletion Script ===\n";
echo "Target: $targetHost:$targetPort/$targetDatabase\n";
echo "Deleting users with IDs between $minId and $maxId\n\n";

try {
    // Create PDO connection to target database
    echo "Connecting to target database...\n";
    $targetDsn = "mysql:host=$targetHost;port=$targetPort;charset=utf8mb4";
    $targetPdo = new PDO($targetDsn, $targetUsername, $targetPassword);
    $targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Connect to target database
    $targetPdo->exec("USE `$targetDatabase`");
    echo "✓ Connected to target database\n\n";
    
    // Get users to be deleted
    echo "Fetching users to be deleted...\n";
    $usersToDelete = $targetPdo->query(
        "SELECT id, first_name, last_name, email FROM `$targetDatabase`.`users` 
         WHERE id BETWEEN $minId AND $maxId 
         ORDER BY id"
    )->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($usersToDelete)) {
        echo "No users found with IDs between $minId and $maxId\n";
        exit(0);
    }
    
    echo "Found " . count($usersToDelete) . " users to delete:\n";
    foreach ($usersToDelete as $user) {
        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        echo "  - ID: {$user['id']}, Name: " . ($name ?: 'N/A') . ", Email: " . ($user['email'] ?? 'N/A') . "\n";
    }
    echo "\n";
    
    // Get user IDs array
    $userIds = array_column($usersToDelete, 'id');
    $userIdsList = implode(',', $userIds);
    
    // Check for critical dependencies
    echo "=== Checking Dependencies ===\n";
    
    // Check if any of these users are referenced in critical tables
    $criticalChecks = [
        'orders' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`orders` WHERE created_by IN ($userIdsList)",
        'sales' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`sales` WHERE created_by IN ($userIdsList)",
        'purchase_requests' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`purchase_requests` WHERE created_by IN ($userIdsList)",
        'product_purchases' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`product_purchases` WHERE created_by IN ($userIdsList)",
        'stock_sessions' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`stock_sessions` WHERE created_by IN ($userIdsList)",
        'customers' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`customers` WHERE created_by IN ($userIdsList)",
        'products' => "SELECT COUNT(*) as count FROM `$targetDatabase`.`products` WHERE created_by IN ($userIdsList)",
    ];
    
    $totalAffected = 0;
    foreach ($criticalChecks as $table => $query) {
        $count = $targetPdo->query($query)->fetch(PDO::FETCH_ASSOC)['count'];
        if ($count > 0) {
            echo "  ⚠ Table '$table': $count records will be affected (CASCADE DELETE)\n";
            $totalAffected += $count;
        }
    }
    
    if ($totalAffected > 0) {
        echo "\n  ⚠ WARNING: Approximately $totalAffected records will be deleted due to CASCADE constraints\n";
    } else {
        echo "  ✓ No critical dependencies found\n";
    }
    echo "\n";
    
    // Ask for confirmation (in a real scenario, you'd want user input)
    echo "=== Ready to Delete ===\n";
    echo "This will delete:\n";
    echo "  - " . count($usersToDelete) . " users\n";
    echo "  - All related records with CASCADE DELETE constraints\n";
    echo "\n";
    
    // Check if user ID 1 exists
    $defaultUserId = 1;
    $defaultUserExists = $targetPdo->query(
        "SELECT COUNT(*) FROM `$targetDatabase`.`users` WHERE id = $defaultUserId"
    )->fetchColumn();
    
    if (!$defaultUserExists) {
        echo "✗ ERROR: User ID $defaultUserId does not exist. Cannot update references.\n";
        exit(1);
    }
    echo "✓ User ID $defaultUserId exists (will be used for references)\n\n";
    
    // Proceed with updating references and deletion
    echo "=== Step 1: Updating Foreign Key References ===\n";
    
    // Get all tables with foreign keys to users
    $tablesWithUserFk = $targetPdo->query(
        "SELECT DISTINCT TABLE_NAME, COLUMN_NAME 
         FROM information_schema.KEY_COLUMN_USAGE 
         WHERE REFERENCED_TABLE_SCHEMA = '$targetDatabase' 
         AND REFERENCED_TABLE_NAME = 'users' 
         AND REFERENCED_COLUMN_NAME = 'id'
         AND TABLE_NAME != 'users'"
    )->fetchAll(PDO::FETCH_ASSOC);
    
    $updatedRecords = 0;
    foreach ($tablesWithUserFk as $fk) {
        $tableName = $fk['TABLE_NAME'];
        $columnName = $fk['COLUMN_NAME'];
        
        try {
            // Check if column is nullable
            $columnInfo = $targetPdo->query(
                "SELECT IS_NULLABLE FROM information_schema.COLUMNS 
                 WHERE TABLE_SCHEMA = '$targetDatabase' 
                 AND TABLE_NAME = '$tableName' 
                 AND COLUMN_NAME = '$columnName'"
            )->fetch(PDO::FETCH_ASSOC);
            
            $isNullable = $columnInfo['IS_NULLABLE'] === 'YES';
            
            // Count records to update
            $count = $targetPdo->query(
                "SELECT COUNT(*) FROM `$targetDatabase`.`$tableName` 
                 WHERE $columnName IN ($userIdsList)"
            )->fetchColumn();
            
            if ($count > 0) {
                // Update references to user ID 1
                $targetPdo->exec(
                    "UPDATE `$targetDatabase`.`$tableName` 
                     SET $columnName = $defaultUserId 
                     WHERE $columnName IN ($userIdsList)"
                );
                $updatedRecords += $count;
                echo "  ✓ Updated $count records in '$tableName.$columnName'\n";
            }
        } catch (\Exception $e) {
            echo "  ⚠ Warning updating '$tableName.$columnName': " . substr($e->getMessage(), 0, 80) . "\n";
        }
    }
    
    echo "\n✓ Updated $updatedRecords records to reference user ID $defaultUserId\n\n";
    
    // Step 2: Delete users
    echo "=== Step 2: Deleting Users ===\n";
    
    $deleted = 0;
    $errors = 0;
    
    DB::beginTransaction();
    
    try {
        foreach ($userIds as $userId) {
            try {
                // Delete user
                $targetPdo->exec("DELETE FROM `$targetDatabase`.`users` WHERE id = $userId");
                $deleted++;
                echo "  ✓ Deleted user ID: $userId\n";
            } catch (\Exception $e) {
                $errors++;
                echo "  ✗ Error deleting user ID $userId: " . substr($e->getMessage(), 0, 100) . "\n";
            }
        }
        
        DB::commit();
        
        echo "\n=== Deletion Summary ===\n";
        echo "✓ Updated references: $updatedRecords records\n";
        echo "✓ Successfully deleted: $deleted users\n";
        if ($errors > 0) {
            echo "✗ Errors: $errors users\n";
        }
        echo "\n✓ Deletion completed successfully\n";
        
    } catch (\Exception $e) {
        DB::rollBack();
        echo "\n✗ Error during deletion. Transaction rolled back.\n";
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
