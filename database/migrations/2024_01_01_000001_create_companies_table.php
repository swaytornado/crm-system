<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('name', 255);
            $table->string('legal_name', 255)->nullable();
            $table->string('inn', 20)->nullable()->unique();
            $table->string('kpp', 20)->nullable();
            $table->string('ogrn', 20)->nullable()->unique();
            $table->string('website', 500)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('fax', 50)->nullable();
            $table->integer('employees_count')->nullable();
            $table->enum('industry', [
                'technology',
                'healthcare',
                'finance',
                'retail',
                'manufacturing',
                'education',
                'real_estate',
                'consulting',
                'other',
            ])->nullable();
            $table->enum('type', [
                'llc',
                'jsc',
                'individual',
                'partnership',
                'government',
                'non_profit',
                'other',
            ])->nullable();
            $table->enum('status', ['lead', 'prospect', 'customer', 'partner', 'inactive'])->default('lead');
            $table->text('description')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->fulltext(['name', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
