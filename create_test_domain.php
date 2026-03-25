<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Get or create a user for created_by
$user = User::first();
if (!$user) {
    // Create a default user if none exists
    $user = User::create([
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => Hash::make('password'), // Properly hashed password
    ]);
    echo "Created default user with ID: {$user->id}\n";
}

// Create a test domain
$domain = Domain::create([
    'name' => 'example.com',
    'ahrefs_target' => 'example.com',
    'monitor_enabled' => true,
    'recovery_date' => now()->subMonths(6)->toDateString(), // 6 months ago
    'notes' => 'Test domain for SEO monitoring',
    'created_by' => $user->id,
]);

echo "Created test domain with ID: {$domain->id}\n";
echo "Domain name: {$domain->name}\n";
echo "Recovery date: {$domain->recovery_date}\n";
echo "Days since recovery: {$domain->days_since_recovery}\n";