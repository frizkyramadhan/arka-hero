<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('name', 'hcl-acknowledge-exempt')->first();
        if ($role) {
            $role->users()->detach();
            $role->permissions()->detach();
            $role->delete();
        }

        $permission = Permission::query()->where('name', 'leave.hcl-acknowledge.exempt')->first();
        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permission = Permission::findOrCreate('leave.hcl-acknowledge.exempt');
        Role::findOrCreate('hcl-acknowledge-exempt')->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
