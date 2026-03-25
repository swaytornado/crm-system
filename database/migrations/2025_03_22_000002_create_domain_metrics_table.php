<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->cascadeOnDelete();

            // Ahrefs метрики
            $table->integer('dr')->nullable();                  // Domain Rating
            $table->integer('ur')->nullable();                  // URL Rating
            $table->integer('backlinks_count')->nullable();      // всего ссылок
            $table->integer('referring_domains')->nullable();    // домены-доноры
            $table->integer('traffic')->nullable();             // органический трафик
            $table->integer('traffic_value')->nullable();        // стоимость трафика в $
            $table->integer('organic_keywords')->nullable();     // ключи в топе
            $table->integer('organic_keywords_top3')->nullable(); // в топ-3
            $table->integer('organic_keywords_top10')->nullable(); // в топ-10

            // Индексация (GSC + Screaming Frog)
            $table->integer('total_pages')->nullable();         // всего страниц (SF)
            $table->integer('indexed_pages')->nullable();       // в индексе (GSC)
            $table->integer('not_indexed_pages')->nullable(); // не в индексе
            $table->decimal('indexed_percent', 5, 2)->nullable(); // % в индексе

            // Ссылки (детализация)
            $table->integer('do_follow_links')->nullable();    // dofollow
            $table->integer('no_follow_links')->nullable();    // nofollow
            $table->integer('toxic_links')->nullable();        // токсичные
            $table->integer('good_links')->nullable();         // качественные

            // Контент
            $table->integer('articles_count')->nullable();      // кол-во статей
            $table->integer('pages_in_top')->nullable();       // страниц в топе

            // Период (для истории)
            $table->date('metric_date');                      // дата метрики
            $table->enum('source', ['ahrefs', 'gsc', 'screaming_frog', 'manual'])->default('ahrefs');

            // Дельты (относительно предыдущего)
            $table->integer('dr_delta')->nullable();
            $table->integer('traffic_delta')->nullable();
            $table->integer('backlinks_delta')->nullable();

            $table->timestamps();

            $table->unique(['domain_id', 'metric_date', 'source']);
            $table->index(['domain_id', 'metric_date']);
            $table->index('metric_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_metrics');
    }
};
