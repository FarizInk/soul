<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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
        $this->seedAdmin();

        // Demo accounts with well-known passwords — never create them in production.
        if (app()->isProduction()) {
            return;
        }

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

    /**
     * Create the admin account. The password comes from ADMIN_PASSWORD; in
     * production a missing value falls back to a random one that is printed
     * once to the seeder output (container logs on first deploy) — never a
     * default that is readable from the repository.
     */
    private function seedAdmin(): void
    {
        $email = 'me@fariz.dev';

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD');
        $generated = false;

        if (blank($password)) {
            if (app()->isProduction()) {
                $password = Str::password(24, symbols: false);
                $generated = true;
            } else {
                $password = 'password';
            }
        }

        User::create([
            'email' => $email,
            'name' => 'Fariz',
            'password' => bcrypt($password),
            'is_admin' => true,
            'role' => 'admin',
        ]);

        if ($generated) {
            $this->command?->warn("Admin {$email} created with generated password: {$password}");
            $this->command?->warn('Change it after the first login.');
        }
    }
}
