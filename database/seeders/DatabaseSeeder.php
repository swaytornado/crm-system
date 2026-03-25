<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
        ]);

        // Create admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // Create test user
        $testUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'first_name' => 'Test',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // Assign roles
        $admin->assignRole('admin');
        $testUser->assignRole('user');

        // Create default pipeline with stages
        $pipeline = Pipeline::create([
            'name' => 'Sales Pipeline',
            'description' => 'Default sales pipeline',
            'is_active' => true,
            'sort_order' => 1,
            'stages' => [
                ['name' => 'Lead', 'probability' => 10, 'color' => '#94A3B8'],
                ['name' => 'Qualification', 'probability' => 25, 'color' => '#3B82F6'],
                ['name' => 'Proposal', 'probability' => 50, 'color' => '#F59E0B'],
                ['name' => 'Negotiation', 'probability' => 75, 'color' => '#EF4444'],
                ['name' => 'Won', 'probability' => 100, 'color' => '#10B981', 'is_won' => true],
                ['name' => 'Lost', 'probability' => 0, 'color' => '#6B7280', 'is_lost' => true],
            ],
        ]);

        foreach ($pipeline->stages as $index => $stageData) {
            PipelineStage::create([
                'pipeline_id' => $pipeline->id,
                'name' => $stageData['name'],
                'slug' => \Illuminate\Support\Str::slug($stageData['name']),
                'sort_order' => $index,
                'is_won' => $stageData['is_won'] ?? false,
                'is_lost' => $stageData['is_lost'] ?? false,
                'settings' => [
                    'probability' => $stageData['probability'],
                    'color' => $stageData['color'],
                ],
            ]);
        }

        // Create some sample companies and contacts
        \App\Models\Company::factory(20)->create();
        \App\Models\Contact::factory(50)->create();
    }
}