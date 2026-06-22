<?php

namespace Database\Seeders;

use App\Models\Treatment;
use Illuminate\Database\Seeder;

class TreatmentSeeder extends Seeder
{
    public function run(): void
    {
        $treatments = [
            ['name' => 'Limpieza dental', 'duration_minutes' => 30, 'price_cents' => 4500],
            ['name' => 'Empaste', 'duration_minutes' => 45, 'price_cents' => 6000],
            ['name' => 'Endodoncia', 'duration_minutes' => 90, 'price_cents' => 18000],
            ['name' => 'Extracción', 'duration_minutes' => 40, 'price_cents' => 8000],
            ['name' => 'Revisión', 'duration_minutes' => 20, 'price_cents' => 3000],
            ['name' => 'Blanqueamiento', 'duration_minutes' => 60, 'price_cents' => 25000],
        ];

        foreach ($treatments as $treatment) {
            Treatment::firstOrCreate(
                ['name' => $treatment['name']],
                $treatment
            );
        }
    }
}