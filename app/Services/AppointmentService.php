<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Scheduling\AppointmentScheduler;
use App\Exceptions\AppointmentOverlapException;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    public function __construct(
        private readonly AppointmentScheduler $scheduler,
    ) {}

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
            // Conflicto de agenda: el dentista no puede tener dos citas que se solapen.
            // Dos intervalos [a_ini, a_fin) y [b_ini, b_fin) se solapan si:
            //   a_ini < b_fin  Y  a_fin > b_ini
            // Se comprueba dentro de la transaccion, justo antes de insertar.
            $overlaps = Appointment::query()
                ->where('dentist_id', $scheduled->dentistId)
                ->where('starts_at', '<', $scheduled->endsAt)
                ->where('ends_at', '>', $scheduled->startsAt)
                ->exists();

            if ($overlaps) {
                throw AppointmentOverlapException::forDentist();
            }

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
