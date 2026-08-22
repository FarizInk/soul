<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds for admin and regular users.
     *
     * Uses firstOrCreate so re-seeding on an existing database (e.g. when
     * start-container runs db:seed --force after a recreate) does not throw
     * a UNIQUE constraint violation on users.email.
     */
    public function run(): void
    {
        // Create Admin User
        User::firstOrCreate(
            ['email' => 'me@fariz.dev'],
            [
                'name' => 'Fariz',
                'password' => bcrypt('password'),
                'is_admin' => true,
                'role' => 'admin',
            ],
        );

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
            User::firstOrCreate(
                ['email' => $user['email']],
                $user,
            );
        }
    }
}
