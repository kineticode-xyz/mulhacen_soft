<?php

namespace Database\Seeders;

use App\Models\Dentist;
use Illuminate\Database\Seeder;

class DentistSeeder extends Seeder
{
    public function run(): void
    {
        $dentists = [
            'Dra. Blanca',
            'Dra. Estefanía',
            'Dra. Carmen',
        ];

        foreach ($dentists as $name) {
            Dentist::firstOrCreate(['name' => $name]);
        }
    }
}