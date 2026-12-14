<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['crear posts', 'editar posts', 'eliminar posts', 'ver usuarios'] as $permiso) {
            Permission::findOrCreate($permiso);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('admin')->syncPermissions(['ver usuarios']);
        Role::findOrCreate('user')->syncPermissions(['crear posts', 'editar posts', 'eliminar posts']);
    }
}
