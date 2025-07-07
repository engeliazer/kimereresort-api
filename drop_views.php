<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Use the 'mysql_test' connection
$connection = DB::connection('mysql_test');
echo "Current database: " . $connection->getDatabaseName() . "\n";

// Get all views in the test database
$views = $connection->select("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = 'goldendish_hms_test'");

echo "Found " . count($views) . " views to drop\n";

// Drop each view
foreach ($views as $view) {
    try {
        $connection->statement("DROP VIEW IF EXISTS {$view->TABLE_NAME}");
        echo "Dropped view: {$view->TABLE_NAME}\n";
    } catch (\Exception $e) {
        echo "Error dropping view {$view->TABLE_NAME}: {$e->getMessage()}\n";
    }
}

echo "Done!\n"; 