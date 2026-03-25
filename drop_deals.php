<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
$tables = ['deals', 'pipelines', 'pipeline_stages', 'domains', 'domain_metrics'];
foreach ($tables as $table) {
    if (Schema::hasTable($table)) {
        Schema::dropIfExists($table);
        echo "Dropped $table\n";
    } else {
        echo "$table not exists\n";
    }
}
DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
echo "Done\n";
