<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Ejecutar los seeders de la base de datos.
     */
    public function run(): void
    {
        // Crear roles y permisos primero
        $this->call(RolePermissionSeeder::class);

        // Crear empresa demo
        $company = Company::create([
            'name' => 'FreshMarket',
            'email' => 'contacto@teknobyte.com',
            'phone' => '123456789',
            'address' => 'Dirección Principal',
            'logo' => null,
            'is_active' => true,
        ]);

        // Crear usuario Super Admin
        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Administrador',
            'email' => 'admin@teknobyte.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Super Admin');

        // Crear usuario Gerente
        $gerente = User::create([
            'company_id' => $company->id,
            'name' => 'Gerente',
            'email' => 'gerente@teknobyte.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $gerente->assignRole('Gerente');

        // Crear usuario Cajera
        $cajera = User::create([
            'company_id' => $company->id,
            'name' => 'Cajera',
            'email' => 'cajera@freshmarket.cl',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $cajera->assignRole('Cajera');

        // Crear usuario Contador
        $contador = User::create([
            'company_id' => $company->id,
            'name' => 'Contador',
            'email' => 'contador@teknobyte.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $contador->assignRole('Contador');
    }
}
