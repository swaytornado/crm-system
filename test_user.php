<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::where('email', 'test@example.com')->first();

if ($user) {
    echo "User found: " . $user->email . PHP_EOL;
    echo "Password in DB: " . $user->password . PHP_EOL;
    echo "Password check: " . var_export(Hash::check('password', $user->password), true) . PHP_EOL;
} else {
    echo "User not found" . PHP_EOL;
}