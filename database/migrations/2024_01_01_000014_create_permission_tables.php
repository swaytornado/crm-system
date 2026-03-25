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
        // Drop tables if they exist to recreate with correct structure
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');

        // Create permissions table with Spatie's expected structure plus our custom columns
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web'); // Add guard_name as expected by Spatie
            $table->string('resource_type')->nullable(); // Our custom column
            $table->string('action')->nullable(); // Our custom column
            $table->timestamps();
        });

        // Create roles table with Spatie's expected structure
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('guard_name')->default('web'); // Add guard_name as expected by Spatie
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // Create model_has_permissions table (Spatie's structure)
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->bigInteger('model_id')->unsigned();
            $table->string('model_type');
            $table->foreignId('permission_id')->constrained()->onDelete('cascade');

            $table->primary(['model_id', 'model_type', 'permission_id']);
            $table->index('model_id');
            $table->index('model_type');
        });

        // Create role_has_permissions table (Spatie's structure)
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->onDelete('cascade');
            $table->foreignId('role_id')->constrained()->onDelete('cascade');

            $table->primary(['permission_id', 'role_id']);
        });

        // Create model_has_roles table (Spatie's structure)
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->bigInteger('model_id')->unsigned();
            $table->string('model_type');
            $table->foreignId('role_id')->constrained()->onDelete('cascade');

            $table->primary(['model_id', 'model_type', 'role_id']);
            $table->index('model_id');
            $table->index('model_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};