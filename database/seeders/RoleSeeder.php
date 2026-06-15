<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::findOrCreate('admin', 'web');
        $student = Role::findOrCreate('student', 'web');
        $teacher = Role::findOrCreate('teacher', 'web');
        $parent = Role::findOrCreate('parent', 'web');

        $admin->syncPermissions(PermissionSeeder::PERMISSIONS);

        $student->syncPermissions([
            'dashboard.view',
            'courses.view',
            'exercises.view',
            'homework.use',
            'study-plan.view',
            'exams.view',
            'leaderboard.view',
            'ai-tools.use',
            'notifications.view',
            'settings.manage',
            'profile.manage',
            'billing.manage',
            'data.export',
            'data.delete',
        ]);

        $teacher->syncPermissions([
            'dashboard.view',
            'courses.view',
            'courses.manage',
            'exercises.view',
            'exercises.manage',
            'homework.use',
            'study-plan.view',
            'exams.view',
            'exams.manage',
            'leaderboard.view',
            'ai-tools.use',
            'notifications.view',
            'settings.manage',
            'profile.manage',
            'billing.manage',
            'data.export',
        ]);

        $parent->syncPermissions([
            'parent-dashboard.view',
            'study-plan.view',
            'leaderboard.view',
            'notifications.view',
            'settings.manage',
            'profile.manage',
            'billing.manage',
            'data.export',
        ]);

        User::query()->where('role', 'admin')->get()->each->assignRole($admin);
        User::query()->where('role', 'student')->get()->each->assignRole($student);
        User::query()->where('role', 'teacher')->get()->each->assignRole($teacher);
        User::query()->where('role', 'parent')->get()->each->assignRole($parent);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
