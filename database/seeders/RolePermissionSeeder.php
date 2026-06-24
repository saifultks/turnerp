<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Roles::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (Roles::allRoles() as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach (Roles::rolePermissions() as $roleName => $permissions) {
            Role::findByName($roleName, 'web')->syncPermissions($permissions);
        }
    }
}
