<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Scheduling\AppointmentScheduler;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    public function __construct(
        private readonly AppointmentScheduler $scheduler,
    ) {
    }

    /**
     * Crea una cita: valida y calcula con el componente de dominio,
     * persiste con Eloquent y asocia los tratamientos. Todo de forma atómica.
     *
     * @param array{
     *     patient_id: int,
     *     dentist_id: int,
     *     starts_at: string,
     *     duration_minutes: int,
     *     reason: ?string,
     *     treatment_ids: int[]
     * } $data
     */
    public function create(array $data): Appointment
    {
        // 1. El componente de dominio valida y calcula el fin (PHP puro, sin BD).
        $scheduled = $this->scheduler->schedule(
            patientId: $data['patient_id'],
            dentistId: $data['dentist_id'],
            startsAt: $data['starts_at'],
            durationMinutes: $data['duration_minutes'],
            reason: $data['reason'] ?? null,
            treatmentIds: $data['treatment_ids'],
        );

        // 2. Persistencia atómica: cita + asociación de tratamientos.
        return DB::transaction(function () use ($scheduled): Appointment {
            $appointment = Appointment::create([
                'patient_id' => $scheduled->patientId,
                'dentist_id' => $scheduled->dentistId,
                'starts_at' => $scheduled->startsAt,
                'ends_at' => $scheduled->endsAt,
                'duration_minutes' => $scheduled->durationMinutes,
                'reason' => $scheduled->reason,
            ]);

            $appointment->treatments()->attach($scheduled->treatmentIds);

            return $appointment;
        });
    }
}