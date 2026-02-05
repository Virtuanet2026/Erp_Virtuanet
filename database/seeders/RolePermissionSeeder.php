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
            
            // Reportes
            'reports.view',
            'reports.export',
            
            // Configuración
            'settings.view',
            'settings.edit',

            // Promociones
            'promotions.view',
            'promotions.create',
            'promotions.edit',
            'promotions.delete',
            'promotions.toggle',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Crear roles
        $adminRole = Role::create(['name' => 'Super Admin']);
        $adminRole->givePermissionTo(Permission::all());

        $gerenteRole = Role::create(['name' => 'Gerente']);
        $gerenteRole->givePermissionTo([
            'users.view', 'users.create', 'users.edit',
            'dashboard.view',
            'reports.view', 'reports.export',
            'settings.view',
        ]);

        $vendedorRole = Role::create(['name' => 'Vendedor']);
        $vendedorRole->givePermissionTo([
            'dashboard.view',
        ]);

        $contadorRole = Role::create(['name' => 'Contador']);
        $contadorRole->givePermissionTo([
            'dashboard.view',
            'reports.view', 'reports.export',
        ]);
    }
}
