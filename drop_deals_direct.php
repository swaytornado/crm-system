<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Get all tables
$tables = DB::select('SHOW TABLES');
$tableName = 'deals';
foreach ($tables as $table) {
    if (in_array($tableName, (array)$table)) {
        echo "Table $tableName exists\n";
        DB::statement("DROP TABLE `$tableName`");
        echo "Dropped $tableName\n";
    }
}

echo "Done\n";
