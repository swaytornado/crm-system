<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Permissions
        $permissions = [
            // Companies
            'create-company',
            'edit-company',
            'delete-company',
            'view-company',

            // Contacts
            'create-contact',
            'edit-contact',
            'delete-contact',
            'view-contact',

            // Deals
            'create-deal',
            'edit-deal',
            'delete-deal',
            'view-deal',
            'change-deal-stage',

            // Tasks
            'create-task',
            'edit-task',
            'delete-task',
            'view-task',
            'update-task-status',

            // Reports
            'view-reports',
            'export-data',

            // Settings
            'manage-settings',
            'manage-users',
            'manage-pipeline',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles
        $admin = Role::firstOrCreate(['name' => 'admin', 'slug' => 'admin']);
        $manager = Role::firstOrCreate(['name' => 'manager', 'slug' => 'manager']);
        $user = Role::firstOrCreate(['name' => 'user', 'slug' => 'user']);

        // Admin: all permissions
        $admin->syncPermissions(Permission::all());

        // Manager: most permissions except sensitive ones
        $manager->syncPermissions([
            'create-company',
            'edit-company',
            'view-company',
            'create-contact',
            'edit-contact',
            'view-contact',
            'create-deal',
            'edit-deal',
            'view-deal',
            'change-deal-stage',
            'create-task',
            'edit-task',
            'view-task',
            'update-task-status',
            'view-reports',
            'export-data',
        ]);

        // User: basic CRUD for own entities
        $user->syncPermissions([
            'create-company',
            'edit-company',
            'view-company',
            'create-contact',
            'edit-contact',
            'view-contact',
            'create-deal',
            'edit-deal',
            'view-deal',
            'change-deal-stage',
            'create-task',
            'edit-task',
            'view-task',
            'update-task-status',
        ]);
    }
}