<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage_settings',
            'manage_accounts',
            'edit_schedule',
            'publish_schedule',
            'edit_teams',
            'edit_dsp',
            'operate_live_match',
            'judge_match',
            'override_winner',
            'manage_publication',
            'manage_supporter',
            'manage_tickets',
            'manage_content',
            'view_reports',
            'view_statistics',
            'view_audit',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roleMap = [
            UserRole::SUPER_ADMIN->value => $permissions,
            UserRole::ADMIN->value => [
                'edit_schedule',
                'publish_schedule',
                'edit_teams',
                'edit_dsp',
                'override_winner',
                'manage_publication',
                'manage_supporter',
                'manage_tickets',
                'manage_content',
                'view_reports',
                'view_statistics',
            ],
            UserRole::MATCH_COMMISSIONER->value => [
                'judge_match',
                'view_reports',
                'view_statistics',
            ],
            UserRole::OPERATOR_LIVE_MATCH->value => [
                'operate_live_match',
                'override_winner',
            ],
        ];

        foreach ($roleMap as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissions);
        }
    }
}
