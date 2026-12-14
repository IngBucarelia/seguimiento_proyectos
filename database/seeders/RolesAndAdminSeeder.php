<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

/**
 * Crea los roles base, el permiso reservado para el futuro y el
 * usuario administrador por defecto del sistema.
 */
class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Se asegura de que las tablas de permisos existan antes de escribir.
        DB::transaction(function () {
            // --- Roles ---
            Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
            Role::firstOrCreate(['name' => 'colaborador'], ['guard_name' => 'web']);

            // --- Permiso reservado para el futuro (sin rutas activas aún) ---
            Permission::firstOrCreate(
                ['name' => 'submit_improvement_suggestions', 'guard_name' => 'web']
            );

            // --- Usuario administrador por defecto ---
            $admin = User::firstOrCreate(
                ['email' => 'admin@revision.local'],
                [
                    'name'     => 'Administrador del Sistema',
                    'password' => Hash::make('password'),
                ]
            );

            // Asignar rol admin (sin duplicar)
            if (! $admin->hasRole('admin')) {
                $admin->assignRole('admin');
            }
        });
    }
}
