<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            'default_admin' => config('ticket_analytics.default_admin'),
            'additional_admin' => config('ticket_analytics.additional_admin'),
        ];

        foreach ($admins as $adminKey => $admin) {
            $name = (string) ($admin['name'] ?? '');
            $email = (string) ($admin['email'] ?? '');
            $password = $admin['password'] ?? null;

            if ($adminKey === 'additional_admin' && $email === '' && empty($password)) {
                continue;
            }

            if ($email === '' || empty($password)) {
                $prefix = $adminKey === 'additional_admin' ? 'ADMIN_SEED_SECOND' : 'ADMIN_SEED';
                throw new RuntimeException("{$prefix}_EMAIL and {$prefix}_PASSWORD must both be configured before running AdminSeeder.");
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
}

