<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        // Usuario Admin por defecto
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'      => 'Administrador SIM',
                'email'     => 'admin@sim.local',
                'password'  => Hash::make('SIM2026*'),
                'role_id'   => 1, // Admin
                'position'  => 'Administrador del Sistema',
                'is_active' => true,
            ]
        );

        // Usuario Supervisor
        User::updateOrCreate(
            ['username' => 'supervisor'],
            [
                'name'      => 'Supervisor Mantenimiento',
                'email'     => 'supervisor@sim.local',
                'password'  => Hash::make('SIM2026*'),
                'role_id'   => 2, // Supervisor
                'position'  => 'Supervisor de Mantenimiento',
                'is_active' => true,
            ]
        );

        // Usuario Operador
        User::updateOrCreate(
            ['username' => 'operador1'],
            [
                'name'      => 'Operador Uno',
                'email'     => 'operador1@sim.local',
                'password'  => Hash::make('SIM2026*'),
                'role_id'   => 3, // Operador
                'position'  => 'Operador de Maquinaria',
                'is_active' => true,
            ]
        );

        $this->command->info('✅ Usuarios iniciales creados correctamente.');
        $this->command->info('   Admin:      admin / SIM2026*');
        $this->command->info('   Supervisor: supervisor / SIM2026*');
        $this->command->info('   Operador:   operador1 / SIM2026*');
    }
}
