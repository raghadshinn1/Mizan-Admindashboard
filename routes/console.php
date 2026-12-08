<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('owner:create', function () {
    $name = $this->ask('Owner name');
    $email = strtolower((string) $this->ask('Owner email'));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::query()->where('email', $email)->exists()) {
        $this->error('Enter a valid email address that is not already in use.');
        return 1;
    }

    $password = (string) $this->secret('Password (minimum 12 characters)');
    if (strlen($password) < 12 || $password !== (string) $this->secret('Confirm password')) {
        $this->error('The password must be at least 12 characters and both entries must match.');
        return 1;
    }

    User::create([
        'company_id' => null,
        'name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'owner',
        'is_active' => true,
        'created_at' => now(),
    ]);

    $this->info('Platform owner created. Sign in at /admin.');
    return 0;
})->purpose('Create a platform owner account');
