<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use App\Domain\Scheduling\Exceptions\InvalidAppointmentException;
use DateTimeImmutable;
use Exception;

/**
 * Componente de dominio en PHP puro que encapsula la creación de citas.
 *
 * Reemplaza la función legacy `crearCita`, corrigiendo sus problemas:
 *  - Sin acceso a base de datos ni credenciales (no es su responsabilidad).
 *  - Sin concatenación SQL (no construye consultas).
 *  - Validación explícita en lugar de comprobaciones frágiles.
 *  - Cálculo de fechas con objetos inmutables, no aritmética de timestamps.
 *  - Devuelve un objeto tipado o lanza una excepción, en vez de strings "OK"/"ERROR".
 */
final class AppointmentScheduler
{
    /**
     * Valida los datos de entrada y calcula la cita resultante.
     *
     * @param int[] $treatmentIds
     * @throws InvalidAppointmentException
     */
    public function schedule(
        int $patientId,
        int $dentistId,
        string $startsAt,
        int $durationMinutes,
        ?string $reason = null,
        array $treatmentIds = [],
    ): ScheduledAppointment {
        if ($patientId <= 0) {
            throw InvalidAppointmentException::missingPatient();
        }

        if ($dentistId <= 0) {
            throw InvalidAppointmentException::missingDentist();
        }

        if ($durationMinutes <= 0) {
            throw InvalidAppointmentException::invalidDuration();
        }

        $start = $this->parseStart($startsAt);
        $end = $start->modify("+{$durationMinutes} minutes");

        return new ScheduledAppointment(
            patientId: $patientId,
            dentistId: $dentistId,
            startsAt: $start,
            endsAt: $end,
            durationMinutes: $durationMinutes,
            reason: $reason,
            treatmentIds: array_values(array_unique($treatmentIds)),
        );
    }

    private function parseStart(string $startsAt): DateTimeImmutable
    {
        try {
            $start = new DateTimeImmutable($startsAt);
        } catch (Exception) {
            throw InvalidAppointmentException::invalidStart();
        }

        return $start;
    }
}