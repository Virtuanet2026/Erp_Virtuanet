<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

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
            
            // Productos
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
            
            // Clientes
            'customers.view',
            'customers.create',
            'customers.edit',
            'customers.delete',
            
            // Proveedores
            'suppliers.view',
            'suppliers.create',
            'suppliers.edit',
            'suppliers.delete',
            
            // Ventas
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.delete',
            
            // Cotizaciones
            'quotations.view',
            'quotations.create',
            'quotations.edit',
            'quotations.delete',
            
            // Compras
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'purchases.delete',
            
            // Inventario
            'inventory.view',
            'inventory.adjust',
            'inventory.transfer',
            
            // Reportes
            'reports.view',
            'reports.export',
            
            // Configuración
            'settings.view',
            'settings.edit',
            
            // Cuentas por Cobrar
            'receivables.view',
            'receivables.collect',
            
            // Cuentas por Pagar
            'payables.view',
            'payables.pay',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Crear roles (verificar si ya existen)
        $adminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $adminRole->syncPermissions(Permission::all());

        $gerenteRole = Role::firstOrCreate(['name' => 'Gerente']);
        $gerenteRole->syncPermissions([
            'users.view', 'users.create', 'users.edit',
            'dashboard.view',
            'products.view', 'products.create', 'products.edit',
            'customers.view', 'customers.create', 'customers.edit',
            'suppliers.view', 'suppliers.create', 'suppliers.edit',
            'sales.view', 'sales.create', 'sales.edit',
            'quotations.view', 'quotations.create', 'quotations.edit',
            'purchases.view', 'purchases.create', 'purchases.edit',
            'inventory.view', 'inventory.adjust', 'inventory.transfer',
            'receivables.view', 'receivables.collect',
            'payables.view', 'payables.pay',
            'reports.view', 'reports.export',
            'settings.view',
        ]);

        $vendedorRole = Role::firstOrCreate(['name' => 'Vendedor']);
        $vendedorRole->syncPermissions([
            'dashboard.view',
            'products.view',
            'customers.view', 'customers.create', 'customers.edit',
            'sales.view', 'sales.create',
            'quotations.view', 'quotations.create', 'quotations.edit',
            'inventory.view',
        ]);

        $contadorRole = Role::firstOrCreate(['name' => 'Contador']);
        $contadorRole->syncPermissions([
            'dashboard.view',
            'sales.view',
            'purchases.view',
            'receivables.view', 'receivables.collect',
            'payables.view', 'payables.pay',
            'reports.view', 'reports.export',
        ]);
        
        $almaceneroRole = Role::firstOrCreate(['name' => 'Almacenero']);
        $almaceneroRole->syncPermissions([
            'dashboard.view',
            'products.view',
            'inventory.view', 'inventory.adjust', 'inventory.transfer',
            'purchases.view',
        ]);
    }
}
