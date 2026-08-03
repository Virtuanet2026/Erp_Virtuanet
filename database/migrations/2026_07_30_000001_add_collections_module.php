<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedSmallInteger('credit_days')
                ->default(30)
                ->after('credit_limit');
        });

        $now = now();

        foreach (['collections.view', 'collections.manage'] as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $permission,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissions = DB::table('permissions')
            ->whereIn('name', ['collections.view', 'collections.manage'])
            ->pluck('id', 'name');

        DB::table('roles')
            ->whereIn('name', ['Super Admin', 'Gerente', 'Contador'])
            ->pluck('id')
            ->each(function (int $roleId) use ($permissions): void {
                foreach ($permissions as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            });
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', ['collections.view', 'collections.manage'])
            ->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('credit_days');
        });
    }
};
