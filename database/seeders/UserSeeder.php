<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@portfolio.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => 'admin',
            'status' => 'active',
        ]);

        User::create([
            'name' => 'Editor',
            'email' => 'editor@portfolio.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => 'editor',
            'status' => 'active',
        ]);

        User::create([
            'name' => 'Test User',
            'email' => 'user@portfolio.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => 'user',
            'status' => 'active',
        ]);
    }
}
