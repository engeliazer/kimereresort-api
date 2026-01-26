<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Source database configuration
$sourceHost = '127.0.0.1';
$sourcePort = '3306';
$sourceDatabase = 'kimere_hms';
$sourceUsername = 'root';
$sourcePassword = '';

// Failed views from the output
$failedViews = [
    'vw_company_portfolio',
    'vw_customer_portfolio',
    'vw_sales_vs_requisitions'
];

try {
    // Create PDO connection to source database
    $sourceDsn = "mysql:host=$sourceHost;port=$sourcePort;dbname=$sourceDatabase;charset=utf8mb4";
    $sourcePdo = new PDO($sourceDsn, $sourceUsername, $sourcePassword);
    $sourcePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== Failed Views Analysis ===\n\n";
    
    foreach ($failedViews as $viewName) {
        echo "View: $viewName\n";
        echo str_repeat("-", 80) . "\n";
        
        try {
            // Get view definition
            $viewDef = $sourcePdo->query("SHOW CREATE VIEW `$sourceDatabase`.`$viewName`")->fetch(PDO::FETCH_ASSOC);
            $createView = $viewDef['Create View'];
            
            // Extract dependencies - look for view references
            $dependencies = [];
            
            // Find all references to views (vw_ prefix) and other tables
            // Pattern: `database`.`table` or `table` or table
            preg_match_all('/`?(\w+)`?\.`?(\w+)`?|FROM\s+`?(\w+)`?|JOIN\s+`?(\w+)`?/i', $createView, $matches);
            
            // Also look specifically for view names with vw_ prefix
            preg_match_all('/`?(\w+)?`?\.?`?(vw_\w+)`?/i', $createView, $viewMatches);
            
            if (!empty($viewMatches[2])) {
                foreach ($viewMatches[2] as $viewRef) {
                    if ($viewRef && $viewRef !== $viewName) {
                        $dependencies[] = $viewRef;
                    }
                }
            }
            
            // Find table/view names after FROM and JOIN
            preg_match_all('/(?:FROM|JOIN)\s+(?:`?\w+`?\.)?`?(\w+)`?/i', $createView, $tableMatches);
            if (!empty($tableMatches[1])) {
                foreach ($tableMatches[1] as $tableRef) {
                    if ($tableRef && $tableRef !== $viewName && !in_array($tableRef, $dependencies)) {
                        // Check if it's a view (starts with vw_ or exists in views list)
                        if (strpos($tableRef, 'vw_') === 0) {
                            $dependencies[] = $tableRef;
                        }
                    }
                }
            }
            
            $dependencies = array_unique($dependencies);
            if (!empty($dependencies)) {
                echo "Dependencies (views/tables): " . implode(", ", $dependencies) . "\n";
            } else {
                echo "No clear view dependencies found\n";
            }
            
            // Show full definition
            echo "\nFull Definition:\n";
            echo $createView . "\n";
            
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
        }
        
        echo "\n" . str_repeat("=", 80) . "\n\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
