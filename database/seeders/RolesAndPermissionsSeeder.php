<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $permissions = [
            'widget_StatsOverview',
            'view_translation',
            'update_translation',
            'delete_translation',
            'view_setting',
            'update_setting',
            'delete_setting',

            'model.create',
            'model.edit',
            'field.edit',
            'entry.view',
            'entry.edit',
            'entry.delete',
            'plugin.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $editor = Role::query()->firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $viewer = Role::query()->firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);

        $superAdmin->syncPermissions(Permission::all());
        $editor->syncPermissions(['entry.view', 'entry.edit']);
        $viewer->syncPermissions(['entry.view']);

        $user = User::query()->firstOrCreate(
            ['email' => 'admin@safaroff.com'],
            [
                'name' => 'Admin Safaroff',
                'password' => Hash::make('password'),
                'email_verified_at' => $now,
            ]
        );

        if (!$user->hasRole('super_admin')) {
            $user->assignRole($superAdmin);
        }

        $this->command->info('Seeder completed: CMS roles and permissions synced.');
    }
}
