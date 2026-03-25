<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();

            // Основная инфа
            $table->string('name')->unique();           // example.com
            $table->enum('status', ['active', 'dropped', 'expired', 'parked'])->default('active');

            // Доменная инфа (WHOIS)
            $table->date('registered_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->integer('age_days')->nullable();    // computed

            // Восстановление (для дропов)
            $table->date('recovered_at')->nullable();   // дата восстановления
            $table->integer('days_since_recovery')->nullable();

            // Настройки мониторинга
            $table->boolean('monitor_enabled')->default(true);
            $table->string('ahrefs_target')->nullable(); // домен для Ahrefs (если отличается)

            // Метаданные
            $table->json('tags')->nullable();           // ["pbn", "money"]
            $table->text('notes')->nullable();

            // Статусы API
            $table->string('ahrefs_last_error', 1000)->nullable(); // Increased length for long error messages
            $table->timestamp('ahrefs_checked_at')->nullable();

            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('project_id');
            $table->index('monitor_enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
