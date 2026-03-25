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
            // Delta columns for existing numeric fields (if not already exist)
            $table->integer('ur_delta')->nullable()->after('ur');
            $table->integer('organic_keywords_delta')->nullable()->after('organic_keywords');
            $table->integer('do_follow_links_delta')->nullable()->after('no_follow_links');
            $table->integer('no_follow_links_delta')->nullable()->after('do_follow_links');
            $table->integer('toxic_links_delta')->nullable()->after('toxic_links');
            $table->integer('good_links_delta')->nullable()->after('good_links');
            $table->integer('traffic_value_delta')->nullable()->after('traffic_value');
            $table->integer('referring_domains_delta')->nullable()->after('referring_domains');
            $table->integer('total_pages_delta')->nullable()->after('total_pages');
            $table->integer('indexed_pages_delta')->nullable()->after('indexed_pages');
            $table->integer('pages_in_top_delta')->nullable()->after('pages_in_top');
            $table->integer('articles_count_delta')->nullable()->after('articles_count');

            // Additional fields that might be missing
            $table->integer('impressions')->nullable()->after('organic_keywords_top10');
            $table->integer('impressions_delta')->nullable()->after('impressions');
            $table->integer('ahrefs_rank')->nullable()->after('ur');
            $table->integer('ahrefs_rank_delta')->nullable()->after('ahrefs_rank');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('domain_metrics', function (Blueprint $table) {
            $table->dropColumn([
                'ur_delta',
                'organic_keywords_delta',
                'do_follow_links_delta',
                'no_follow_links_delta',
                'toxic_links_delta',
                'good_links_delta',
                'traffic_value_delta',
                'referring_domains_delta',
                'total_pages_delta',
                'indexed_pages_delta',
                'pages_in_top_delta',
                'articles_count_delta',
                'impressions',
                'impressions_delta',
                'ahrefs_rank',
                'ahrefs_rank_delta',
            ]);
        });
    }
};
