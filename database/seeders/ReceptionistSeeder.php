<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReceptionistSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'recepcion@clinica.test'],
            [
                'name' => 'Recepción Clínica',
                'password' => Hash::make('password'),
            ]
        );
    }
}