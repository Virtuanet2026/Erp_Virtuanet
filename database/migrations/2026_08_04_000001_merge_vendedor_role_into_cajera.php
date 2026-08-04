<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $cajeraRole = Role::firstOrCreate([
            'name' => 'Cajera',
            'guard_name' => 'web',
        ]);
        $vendedorRole = Role::query()
            ->where('name', 'Vendedor')
            ->where('guard_name', 'web')
            ->first();

        if (! $vendedorRole) {
            return;
        }

        DB::transaction(function () use ($cajeraRole, $vendedorRole): void {
            $assignments = DB::table('model_has_roles')
                ->where('role_id', $vendedorRole->id)
                ->get(['model_type', 'model_id']);

            DB::table('users')
                ->where('name', 'Vendedor')
                ->whereIn(
                    'id',
                    $assignments
                        ->where('model_type', App\Models\User::class)
                        ->pluck('model_id'),
                )
                ->update(['name' => 'Cajera']);

            foreach ($assignments as $assignment) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $cajeraRole->id,
                    'model_type' => $assignment->model_type,
                    'model_id' => $assignment->model_id,
                ]);
            }

            DB::table('model_has_roles')->where('role_id', $vendedorRole->id)->delete();
            DB::table('role_has_permissions')->where('role_id', $vendedorRole->id)->delete();
            DB::table('roles')->where('id', $vendedorRole->id)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::firstOrCreate([
            'name' => 'Vendedor',
            'guard_name' => 'web',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
