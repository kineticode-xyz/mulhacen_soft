<?php

namespace Database\Seeders;

use App\Models\Speciality;
use App\Models\Treatment;
use Illuminate\Database\Seeder;

class TreatmentSeeder extends Seeder
{
    public function run(): void
    {
        // Datos del enunciado (seccion "Datos para la BD").
        // price_cents = importe base en centimos (3999,95 EUR -> 399995).
        $treatments = [
            ['name' => 'Brackets',               'speciality' => 'Ortodoncia', 'price_cents' => 399995, 'duration_minutes' => 45],
            ['name' => 'Composite',              'speciality' => 'Prótesis',   'price_cents' => 68000,  'duration_minutes' => 60],
            ['name' => 'Exp. Maxilar',           'speciality' => 'Cirugía',    'price_cents' => 900000, 'duration_minutes' => 120],
            ['name' => 'Radiografía panorámica', 'speciality' => 'Diagnosis',  'price_cents' => 5000,   'duration_minutes' => 10],
            ['name' => 'Blanqueamiento',         'speciality' => 'General',    'price_cents' => 19962,  'duration_minutes' => 20],
        ];

        foreach ($treatments as $t) {
            $speciality = Speciality::where('name', $t['speciality'])->firstOrFail();

            Treatment::firstOrCreate(
                ['name' => $t['name']],
                [
                    'speciality_id'    => $speciality->id,
                    'price_cents'      => $t['price_cents'],
                    'duration_minutes' => $t['duration_minutes'],
                ]
            );
        }
    }
}
