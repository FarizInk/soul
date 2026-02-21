<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds for admin and regular users.
     */
    public function run(): void
    {
        // Create Admin User
        User::create([
            'name' => 'Fariz',
            'email' => 'me@fariz.dev',
            'password' => bcrypt('password'),
            'is_admin' => true,
            'role' => 'admin',
        ]);

        // Create Regular Users (multiple users)
        $users = [
            [
                'name' => 'User One',
                'email' => 'user1@soul.app',
                'password' => bcrypt('user123'),
                'is_admin' => false,
                'role' => 'user',
            ],
            [
                'name' => 'User Two',
                'email' => 'user2@soul.app',
                'password' => bcrypt('user123'),
                'is_admin' => false,
                'role' => 'user',
            ],
            [
                'name' => 'User Three',
                'email' => 'user3@soul.app',
                'password' => bcrypt('user123'),
                'is_admin' => false,
                'role' => 'user',
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
