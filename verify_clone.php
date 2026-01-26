<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$target = 'goldendish_hms_test';
$source = 'goldendish_hms';

echo "=== Verifying Database Clone: $source → $target ===\n\n";

try {
    // Count tables
    echo "Counting Tables...\n";
    $targetTables = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'BASE TABLE'");
    $sourceTables = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'BASE TABLE'");
    $targetTableCount = count($targetTables);
    $sourceTableCount = count($sourceTables);
    
    echo "  Source: $sourceTableCount tables\n";
    echo "  Target: $targetTableCount tables\n";
    echo "  Status: " . ($targetTableCount == $sourceTableCount ? "✓ Match" : "✗ Mismatch") . "\n\n";
    
    // Count views
    echo "Counting Views...\n";
    $targetViews = DB::select("SHOW FULL TABLES FROM `$target` WHERE Table_type = 'VIEW'");
    $sourceViews = DB::select("SHOW FULL TABLES FROM `$source` WHERE Table_type = 'VIEW'");
    $targetViewCount = count($targetViews);
    $sourceViewCount = count($sourceViews);
    
    echo "  Source: $sourceViewCount views\n";
    echo "  Target: $targetViewCount views\n";
    echo "  Status: " . ($targetViewCount == $sourceViewCount ? "✓ Match" : "✗ Mismatch") . "\n";
    
    if ($targetViewCount > 0) {
        echo "  Sample views in target:\n";
        $viewNames = array_map(function($view) {
            return array_values((array) $view)[0];
        }, array_slice($targetViews, 0, 5));
        foreach ($viewNames as $viewName) {
            echo "    - $viewName\n";
        }
        if ($targetViewCount > 5) {
            echo "    ... and " . ($targetViewCount - 5) . " more\n";
        }
    }
    echo "\n";
    
    // Count routines
    echo "Counting Routines (Functions & Procedures)...\n";
    $targetRoutines = DB::select("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?", [$target]);
    $sourceRoutines = DB::select("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?", [$source]);
    $targetRoutineCount = count($targetRoutines);
    $sourceRoutineCount = count($sourceRoutines);
    
    echo "  Source: $sourceRoutineCount routines\n";
    echo "  Target: $targetRoutineCount routines\n";
    echo "  Status: " . ($targetRoutineCount == $sourceRoutineCount ? "✓ Match" : "✗ Mismatch") . "\n";
    
    if ($targetRoutineCount > 0) {
        echo "  Routines in target:\n";
        foreach ($targetRoutines as $routine) {
            echo "    - {$routine->ROUTINE_NAME} ({$routine->ROUTINE_TYPE})\n";
        }
    }
    echo "\n";
    
    // Summary
    echo "=== SUMMARY ===\n";
    echo "Expected from clone command:\n";
    echo "  - Tables: 113\n";
    echo "  - Views: 59\n";
    echo "  - Routines: 13\n\n";
    
    echo "Actual counts in target database:\n";
    echo "  - Tables: $targetTableCount " . ($targetTableCount == 113 ? "✓" : "✗") . "\n";
    echo "  - Views: $targetViewCount " . ($targetViewCount == 59 ? "✓" : "✗") . "\n";
    echo "  - Routines: $targetRoutineCount " . ($targetRoutineCount == 13 ? "✓" : "✗") . "\n\n";
    
    // Check for missing views
    if ($targetViewCount < $sourceViewCount) {
        echo "Missing Views:\n";
        $sourceViewNames = array_map(function($view) {
            return array_values((array) $view)[0];
        }, $sourceViews);
        $targetViewNames = array_map(function($view) {
            return array_values((array) $view)[0];
        }, $targetViews);
        $missingViews = array_diff($sourceViewNames, $targetViewNames);
        foreach ($missingViews as $viewName) {
            echo "  - $viewName\n";
        }
        echo "\n";
    }
    
    // Check for missing routines
    if ($targetRoutineCount < $sourceRoutineCount) {
        echo "Missing Routines:\n";
        $sourceRoutineNames = array_map(function($r) {
            return $r->ROUTINE_NAME;
        }, $sourceRoutines);
        $targetRoutineNames = array_map(function($r) {
            return $r->ROUTINE_NAME;
        }, $targetRoutines);
        $missingRoutines = array_diff($sourceRoutineNames, $targetRoutineNames);
        foreach ($missingRoutines as $routineName) {
            echo "  - $routineName\n";
        }
        echo "\n";
    }
    
    // Overall status
    $allMatch = ($targetTableCount == 113 && $targetViewCount == 59 && $targetRoutineCount == 13);
    if ($allMatch) {
        echo "✓ All counts match expected values!\n";
    } else {
        echo "⚠ Some counts do not match expected values.\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

