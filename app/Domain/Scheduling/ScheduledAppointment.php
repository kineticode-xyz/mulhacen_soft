<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;

/**
 * Resultado inmutable de programar una cita: datos ya validados
 * y con el fin calculado. PHP puro, sin dependencias del framework.
 */
final class ScheduledAppointment
{
    public function __construct(
        public readonly int $patientId,
        public readonly int $dentistId,
        public readonly DateTimeImmutable $startsAt,
        public readonly DateTimeImmutable $endsAt,
        public readonly int $durationMinutes,
        public readonly ?string $reason,
        /** @var int[] */
        public readonly array $treatmentIds,
    ) {
    }
}