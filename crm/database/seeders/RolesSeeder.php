<?php

namespace Database\Seeders;

use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Crée ou met à jour rôles et permissions (idempotent : peut être relancé après une évolution). */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (array_keys(Permissions::PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (array_keys(Permissions::ROLES) as $role) {
            Role::findOrCreate($role, 'web');
        }
        foreach (Permissions::matrix() as $role => $permissions) {
            Role::findByName($role, 'web')->syncPermissions($permissions);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
