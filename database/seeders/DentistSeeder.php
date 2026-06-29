<?php

namespace Database\Seeders;

use App\Models\Dentist;
use App\Models\Speciality;
use Illuminate\Database\Seeder;

class DentistSeeder extends Seeder
{
    public function run(): void
    {
        // Datos del enunciado (seccion "Datos para la BD").
        // "Todas" (Juan Torres) se expande a todas las especialidades existentes:
        // se modela como pertenencia explicita a cada una, no como caso especial.
        $dentists = [
            ['first_name' => 'Roberto', 'last_name' => 'García López',    'specialities' => ['Ortodoncia']],
            ['first_name' => 'Antonio', 'last_name' => 'Sánchez Castro',  'specialities' => ['Ortodoncia', 'Prótesis', 'Diagnosis']],
            ['first_name' => 'Miguel',  'last_name' => 'Díaz Romero',     'specialities' => ['Cirugía', 'General']],
            ['first_name' => 'Juan',    'last_name' => 'Torres Navarro',  'specialities' => '*'], // todas
        ];

        $allSpecialityIds = Speciality::pluck('id', 'name');

        foreach ($dentists as $data) {
            $dentist = Dentist::firstOrCreate(
                ['first_name' => $data['first_name'], 'last_name' => $data['last_name']],
            );

            $ids = $data['specialities'] === '*'
                ? $allSpecialityIds->values()->all()
                : $allSpecialityIds->only($data['specialities'])->values()->all();

            $dentist->specialities()->sync($ids);
        }
    }
}
