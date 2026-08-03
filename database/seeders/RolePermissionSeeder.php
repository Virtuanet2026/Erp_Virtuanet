<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Ejecutar los seeders de la base de datos.
     */
    public function run(): void
    {
        // Resetear roles y permisos en caché
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Crear permisos
        $permissions = [
            // Usuarios
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Roles
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // Dashboard
            'dashboard.view',

            // Ventas
            'sales.view',

            // Aplicación móvil de repartidores
            'deliveries.mobile',

            // Reportes
            'reports.view',
            'reports.export',

            // Configuración
            'settings.view',
            'settings.edit',

            // Cierres de caja
            'cash_closures.view',
            'cash_closures.create',
            'cash_closures.export',

            // Cobranza y líneas de crédito
            'collections.view',
            'collections.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Crear roles
        $adminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::all());

        $gerenteRole = Role::firstOrCreate(['name' => 'Gerente', 'guard_name' => 'web']);
        $gerenteRole->givePermissionTo([
            'users.view', 'users.create', 'users.edit',
            'dashboard.view',
            'sales.view',
            'reports.view', 'reports.export',
            'settings.view',
            'cash_closures.view', 'cash_closures.export',
            'collections.view', 'collections.manage',
        ]);

        $vendedorRole = Role::firstOrCreate(['name' => 'Vendedor', 'guard_name' => 'web']);
        $vendedorRole->givePermissionTo([
            'dashboard.view',
            'sales.view',
            'cash_closures.view', 'cash_closures.create', 'cash_closures.export',
        ]);

        $contadorRole = Role::firstOrCreate(['name' => 'Contador', 'guard_name' => 'web']);
        $contadorRole->givePermissionTo([
            'dashboard.view',
            'sales.view',
            'reports.view', 'reports.export',
            'cash_closures.view', 'cash_closures.export',
            'collections.view', 'collections.manage',
        ]);

        $cajeraRole = Role::firstOrCreate(['name' => 'Cajera', 'guard_name' => 'web']);
        $cajeraRole->givePermissionTo([
            'dashboard.view',
            'sales.view',
            'cash_closures.view', 'cash_closures.create', 'cash_closures.export',
        ]);

        $repartidorRole = Role::firstOrCreate(['name' => 'Repartidor', 'guard_name' => 'web']);
        $repartidorRole->givePermissionTo(['deliveries.mobile']);
    }
}
