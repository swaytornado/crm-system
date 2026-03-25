<?php

// ============================================================
// МИГРАЦИИ — запускать в таком порядке
// ============================================================

// 1. database/migrations/2024_01_01_000001_create_companies_table.php
Schema::create('companies', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('inn', 12)->nullable()->unique();
    $table->string('website')->nullable();
    $table->string('phone')->nullable();
    $table->string('email')->nullable();
    $table->string('industry')->nullable();
    $table->enum('size', ['micro', 'small', 'medium', 'large'])->nullable();
    $table->text('description')->nullable();
    $table->json('custom_fields')->nullable();   // {"field_key": "value"}
    $table->json('social_links')->nullable();    // {"telegram": "@handle"}
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
    $table->softDeletes();

    $table->fullText(['name', 'inn', 'email']);  // MySQL FULLTEXT
});

// 2. database/migrations/2024_01_01_000002_create_contacts_table.php
Schema::create('contacts', function (Blueprint $table) {
    $table->id();
    $table->string('first_name');
    $table->string('last_name');
    $table->string('middle_name')->nullable();
    $table->string('email')->nullable();
    $table->string('phone')->nullable();
    $table->string('position')->nullable();        // Должность
    $table->string('telegram')->nullable();
    $table->enum('status', ['lead', 'active', 'inactive', 'blocked'])->default('lead');
    $table->date('birthdate')->nullable();
    $table->text('description')->nullable();
    $table->json('custom_fields')->nullable();
    $table->json('tags')->nullable();              // ["vip", "partner"]
    $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
    $table->softDeletes();

    $table->fullText(['first_name', 'last_name', 'email', 'phone']);
    $table->index(['status', 'assigned_to']);
    $table->index('company_id');
});

// 3. database/migrations/2024_01_01_000003_create_pipelines_table.php
Schema::create('pipelines', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->boolean('is_default')->default(false);
    $table->timestamps();
});

Schema::create('pipeline_stages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('color', 7)->default('#6366f1');  // HEX
    $table->unsignedTinyInteger('order')->default(0);
    $table->boolean('is_won')->default(false);       // Финальный успешный
    $table->boolean('is_lost')->default(false);      // Финальный провальный
    $table->timestamps();
});

// 4. database/migrations/2024_01_01_000004_create_deals_table.php
Schema::create('deals', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->decimal('amount', 15, 2)->default(0);
    $table->string('currency', 3)->default('RUB');
    $table->enum('status', ['new', 'in_progress', 'won', 'lost'])->default('new');
    $table->date('expected_close_date')->nullable();
    $table->date('closed_at')->nullable();
    $table->unsignedTinyInteger('probability')->default(0);  // 0-100%
    $table->text('description')->nullable();
    $table->json('custom_fields')->nullable();
    $table->foreignId('pipeline_id')->constrained();
    $table->foreignId('stage_id')->constrained('pipeline_stages');
    $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
    $table->softDeletes();

    $table->index(['status', 'assigned_to']);
    $table->index(['stage_id', 'pipeline_id']);
    $table->index('expected_close_date');
});

// 5. database/migrations/2024_01_01_000005_create_activities_table.php
Schema::create('activities', function (Blueprint $table) {
    $table->id();
    $table->enum('type', ['call', 'email', 'meeting', 'task', 'note', 'whatsapp', 'telegram']);
    $table->string('title');
    $table->text('description')->nullable();
    $table->enum('status', ['planned', 'done', 'cancelled'])->default('planned');
    $table->dateTime('scheduled_at')->nullable();   // Когда запланировано
    $table->dateTime('completed_at')->nullable();   // Когда выполнено
    $table->integer('duration_minutes')->nullable(); // Длительность

    // Полиморфная связь — активность может быть у контакта, компании или сделки
    $table->morphs('subject');   // subject_type + subject_id

    $table->foreignId('deal_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();

    $table->index(['subject_type', 'subject_id']);
    $table->index(['status', 'scheduled_at']);
    $table->index('assigned_to');
});

// 6. database/migrations/2024_01_01_000006_create_audit_log_table.php
// owen-it/laravel-auditing создаёт таблицу audits автоматически
// Но если кастомная:
Schema::create('activity_log', function (Blueprint $table) {
    $table->id();
    $table->string('log_name')->nullable();
    $table->text('description');
    $table->nullableMorphs('subject');      // Что изменилось
    $table->nullableMorphs('causer');       // Кто изменил
    $table->json('properties')->nullable(); // old/new values
    $table->timestamps();

    $table->index('log_name');
    $table->index(['subject_type', 'subject_id']);
    $table->index(['causer_type', 'causer_id']);
});

// 7. database/migrations/2024_01_01_000007_create_custom_field_definitions_table.php
// Определения кастомных полей (мета-схема)
Schema::create('custom_field_definitions', function (Blueprint $table) {
    $table->id();
    $table->string('entity_type');           // 'contact', 'deal', 'company'
    $table->string('key');                   // 'utm_source', 'client_tier'
    $table->string('label');                 // 'UTM Source', 'Уровень клиента'
    $table->enum('type', ['text', 'number', 'date', 'select', 'multiselect', 'checkbox', 'url']);
    $table->json('options')->nullable();     // Для select: ["Option 1", "Option 2"]
    $table->boolean('required')->default(false);
    $table->unsignedTinyInteger('order')->default(0);
    $table->timestamps();

    $table->unique(['entity_type', 'key']);
});
