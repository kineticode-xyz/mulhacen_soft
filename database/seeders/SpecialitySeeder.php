<?php

namespace Database\Seeders;

use App\Models\Speciality;
use Illuminate\Database\Seeder;

class SpecialitySeeder extends Seeder
{
    public function run(): void
    {
        // Especialidades del enunciado (sección "Datos para la BD").
        $specialities = ['Ortodoncia', 'Prótesis', 'Cirugía', 'Diagnosis', 'General'];

        foreach ($specialities as $name) {
            Speciality::firstOrCreate(['name' => $name]);
        }
    }
}
