<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $configuredPassword = (string) env('SEED_ADMIN_PASSWORD', '');

        if (app()->isProduction() && ($configuredPassword === '' || $configuredPassword === 'CHANGE_ME_STRONG_ADMIN_PASSWORD')) {
            throw new RuntimeException('Set SEED_ADMIN_PASSWORD yang kuat di .env sebelum menjalankan AdminUserSeeder pada lingkungan produksi.');
        }

        $defaultPassword = $configuredPassword !== '' ? $configuredPassword : 'Bosfest#2026';

        $accounts = [
            [
                'name' => 'Super Admin BOSFEST',
                'email' => 'superadmin@bosfest.local',
                'role' => UserRole::SUPER_ADMIN->value,
            ],
            [
                'name' => 'Admin Panitia STM CUP',
                'email' => 'admin@bosfest.local',
                'role' => UserRole::ADMIN->value,
            ],
            [
                'name' => 'Match Commissioner',
                'email' => 'commissioner@bosfest.local',
                'role' => UserRole::MATCH_COMMISSIONER->value,
            ],
            [
                'name' => 'Operator Live Match 1',
                'email' => 'operator@bosfest.local',
                'role' => UserRole::OPERATOR_LIVE_MATCH->value,
            ],
        ];

        foreach ($accounts as $data) {
            // Use firstOrCreate so re-running seeders never overwrites changed passwords in production.
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($defaultPassword),
                    'email_verified_at' => now(),
                ]
            );

            if ($user->wasRecentlyCreated || $user->roles()->count() === 0) {
                $user->syncRoles([$data['role']]);
            }
        }
    }
}
