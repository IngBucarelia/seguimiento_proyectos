<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Crea los roles base, el permiso de mejoras y el usuario administrador.
 */
class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Se asegura de que las tablas de permisos existan antes de escribir.
        DB::transaction(function () {
            // --- Roles ---
            Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
            $collaboratorRole = Role::firstOrCreate(['name' => 'colaborador'], ['guard_name' => 'web']);

            $submitImprovementPermission = Permission::firstOrCreate(
                ['name' => 'submit_improvement_suggestions', 'guard_name' => 'web']
            );
            $collaboratorRole->givePermissionTo($submitImprovementPermission);

            // --- Usuario administrador por defecto ---
            $admin = User::firstOrCreate(
                ['email' => 'admin@revision.local'],
                [
                    'name' => 'Administrador del Sistema',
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
