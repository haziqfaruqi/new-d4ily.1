<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('DEMO_USER_PASSWORD');
        if (!app()->environment('local', 'testing') || !$password) {
            $this->command?->info('Skipping demo accounts. Set DEMO_USER_PASSWORD locally to enable them.');
            return;
        }

        $users = [
            [
                'name' => 'Demo Admin',
                'email' => 'admin@example.com',
                'password' => bcrypt($password),
                'role' => 'admin',
            ],
            [
                'name' => 'Demo Customer',
                'email' => 'customer@example.com',
                'password' => bcrypt($password),
                'role' => 'customer',
            ],
        ];

        foreach ($users as $user) {
            \App\Models\User::firstOrCreate(
                ['email' => $user['email']],
                $user
            );
        }

        $this->command->info('Demo accounts seeded successfully!');
    }
}
