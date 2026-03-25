<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->unique();
            $table->json('ui_preferences')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->json('pipeline_views')->nullable();
            $table->boolean('email_notifications_enabled')->default(true);
            $table->boolean('push_notifications_enabled')->default(false);
            $table->integer('session_timeout_minutes')->default(60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
