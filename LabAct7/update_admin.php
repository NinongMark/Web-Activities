<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Find or create admin
$admin = User::firstOrCreate(
    ['email' => 's.gonzales.kianmark@cmu.edu.ph'],
    [
        'name' => 'Admin User',
        'role' => 'admin',
        'password' => '123',
    ]
);

$admin->email = 's.gonzales.kianmark@cmu.edu.ph';
$admin->role = 'admin';
$admin->password = '123';
$admin->save();

echo "Admin updated successfully!\n";
echo "Email: s.gonzales.kianmark@cmu.edu.ph\n";
echo "Password: 123\n";
