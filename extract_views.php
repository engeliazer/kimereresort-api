<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$connection = DB::connection('mysql');
$views = $connection->select("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = 'goldendish_hms'");

$file = fopen(__DIR__ . '/public/view_definitions.txt', 'w');

foreach ($views as $view) {
    $viewName = $view->TABLE_NAME;
    $viewDefinition = $connection->select("SHOW CREATE VIEW {$viewName}")[0]->{'Create View'};
    fwrite($file, "View: {$viewName}\n");
    fwrite($file, "Definition: {$viewDefinition}\n\n");
}

fclose($file);

echo "View definitions have been written to /public/view_definitions.txt\n"; 