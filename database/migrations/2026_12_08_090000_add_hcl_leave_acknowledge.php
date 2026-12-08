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
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->boolean('requires_hcl_acknowledge')->nullable();
        });

        Schema::table('approval_plans', function (Blueprint $table) {
            $table->boolean('is_hcl_acknowledge')->default(false);
        });

        $role = Role::findOrCreate('hcl-director');
        $role->givePermissionTo(Permission::findOrCreate('personal.approval.view-pending'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn('requires_hcl_acknowledge');
        });

        Schema::table('approval_plans', function (Blueprint $table) {
            $table->dropColumn('is_hcl_acknowledge');
        });

        Role::query()->where('name', 'hcl-director')->delete();
    }
};
