<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Отключаем проверку внешних ключей для безопасного удаления
        DB::statement('SET FOREIGN_KEY_CHECKS = 0;');

        $tables = [
            'activities',
            'tasks',
            'documents',
            'notes',
            'taggables',
            'tags',
            'shares',
            'deals',
            'pipelines',
            'pipeline_stages',
            'domains',
            'domain_metrics',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
    }

    public function down(): void
    {
        // Нечего отменять
    }
};
