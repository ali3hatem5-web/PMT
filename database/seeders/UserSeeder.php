<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            return;
        }

        User::create([
            'name' => 'Admin User',
            'email' => 'admin@pmt.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Sara Ali',
            'email' => 'sara@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        User::create([
            'name' => 'Omar Hassan',
            'email' => 'omar@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);
    }
}
