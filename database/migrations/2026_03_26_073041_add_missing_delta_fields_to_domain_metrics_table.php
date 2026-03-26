<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('domain_metrics', function (Blueprint $table) {
            // Add missing delta field for backlinks_count
            // The calculateDeltas() method expects backlinks_count_delta
            if (!Schema::hasColumn('domain_metrics', 'backlinks_count_delta')) {
                $table->integer('backlinks_count_delta')->nullable()->after('backlinks_count');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('domain_metrics', function (Blueprint $table) {
            $table->dropColumn('backlinks_count_delta');
        });
    }
};
