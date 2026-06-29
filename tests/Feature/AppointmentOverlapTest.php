<?php

namespace Tests\Feature;

use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Treatment;
use App\Models\Speciality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentOverlapTest extends TestCase
{
    use RefreshDatabase;

    private function seedBasicData(): array
    {
        $speciality = Speciality::create(['name' => 'General']);

        $patient = Patient::create([
            'name' => 'Paciente Uno',
            'email' => 'paciente1@example.com',
            'phone' => '600000000',
        ]);

        $dentist = Dentist::create([
            'first_name' => 'Dentista',
            'last_name' => 'Pruebas',
        ]);

        $treatment = Treatment::create([
            'name' => 'Revisión',
            'speciality_id' => $speciality->id,
            'price_cents' => 5000,
            'duration_minutes' => 30,
        ]);

        return [$patient, $dentist, $treatment];
    }

    public function test_rechaza_una_cita_que_solapa_con_otra_del_mismo_dentista(): void
    {
        Sanctum::actingAs(User::factory()->create());

        [$patient, $dentist, $treatment] = $this->seedBasicData();

        // Primera cita: 10:00 - 10:30
        $this->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'starts_at' => '2026-07-01 10:00',
            'duration_minutes' => 30,
            'reason' => 'Primera',
            'treatment_ids' => [$treatment->id],
        ])->assertCreated();

        // Segunda cita del mismo dentista: 10:15 - 10:45 (solapa) -> 409
        $this->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'starts_at' => '2026-07-01 10:15',
            'duration_minutes' => 30,
            'reason' => 'Solapada',
            'treatment_ids' => [$treatment->id],
        ])->assertStatus(409);
    }

    public function test_permite_citas_consecutivas_que_no_solapan(): void
    {
        Sanctum::actingAs(User::factory()->create());

        [$patient, $dentist, $treatment] = $this->seedBasicData();

        // Primera cita: 10:00 - 10:30
        $this->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'starts_at' => '2026-07-01 10:00',
            'duration_minutes' => 30,
            'reason' => 'Primera',
            'treatment_ids' => [$treatment->id],
        ])->assertCreated();

        // Segunda cita que empieza justo cuando acaba la anterior: 10:30 - 11:00 -> 201
        $this->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'starts_at' => '2026-07-01 10:30',
            'duration_minutes' => 30,
            'reason' => 'Consecutiva',
            'treatment_ids' => [$treatment->id],
        ])->assertCreated();
    }
}
