<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view',
        'parent-dashboard.view',
        'courses.view',
        'courses.manage',
        'exercises.view',
        'exercises.manage',
        'homework.use',
        'study-plan.view',
        'study-plan.manage',
        'planner.video.manage',
        'exams.view',
        'exams.manage',
        'leaderboard.view',
        'ai-tools.use',
        'notifications.view',
        'notifications.manage',
        'settings.manage',
        'profile.manage',
        'billing.manage',
        'users.manage',
        'roles.manage',
        'data.export',
        'data.delete',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
