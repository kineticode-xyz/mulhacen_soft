<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReceptionistSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario recepcionista del enunciado (seccion "Datos para la BD").
        User::updateOrCreate(
            ['email' => 'recepcionista@pruebasmulhacen.com'],
            [
                'name' => 'Recepción Mulhacén',
                'password' => Hash::make('0dHGgfh49v'),
            ]
        );
    }
}
