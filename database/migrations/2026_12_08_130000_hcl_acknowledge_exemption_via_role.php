<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('employees', 'hcl_acknowledge_exempt')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('hcl_acknowledge_exempt');
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasColumn('employees', 'hcl_acknowledge_exempt')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->boolean('hcl_acknowledge_exempt')->default(false);
            });
        }

        Role::query()->where('name', 'hcl-acknowledge-exempt')->delete();
        Permission::query()->where('name', 'leave.hcl-acknowledge.exempt')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
