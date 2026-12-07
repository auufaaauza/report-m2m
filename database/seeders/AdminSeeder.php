<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('ticket_analytics.default_admin.name', 'Administrator');
        $email = (string) config('ticket_analytics.default_admin.email');
        $password = config('ticket_analytics.default_admin.password');

        if ($email === '' || empty($password)) {
            throw new RuntimeException('ADMIN_SEED_EMAIL and ADMIN_SEED_PASSWORD must be configured in environment before running AdminSeeder.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}

