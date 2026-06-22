<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Scheduling\AppointmentScheduler;
use App\Domain\Scheduling\Exceptions\InvalidAppointmentException;
use PHPUnit\Framework\TestCase;

class AppointmentSchedulerTest extends TestCase
{
    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new AppointmentScheduler();
    }

    public function test_calcula_el_fin_sumando_la_duracion_al_inicio(): void
    {
        $appointment = $this->scheduler->schedule(
            patientId: 1,
            dentistId: 2,
            startsAt: '2026-06-23 10:00',
            durationMinutes: 30,
        );

        $this->assertSame('2026-06-23 10:00', $appointment->startsAt->format('Y-m-d H:i'));
        $this->assertSame('2026-06-23 10:30', $appointment->endsAt->format('Y-m-d H:i'));
        $this->assertSame(30, $appointment->durationMinutes);
    }

    public function test_rechaza_un_paciente_invalido(): void
    {
        $this->expectException(InvalidAppointmentException::class);

        $this->scheduler->schedule(
            patientId: 0,
            dentistId: 2,
            startsAt: '2026-06-23 10:00',
            durationMinutes: 30,
        );
    }

    public function test_rechaza_un_dentista_invalido(): void
    {
        $this->expectException(InvalidAppointmentException::class);

        $this->scheduler->schedule(
            patientId: 1,
            dentistId: 0,
            startsAt: '2026-06-23 10:00',
            durationMinutes: 30,
        );
    }

    public function test_rechaza_una_duracion_no_positiva(): void
    {
        $this->expectException(InvalidAppointmentException::class);

        $this->scheduler->schedule(
            patientId: 1,
            dentistId: 2,
            startsAt: '2026-06-23 10:00',
            durationMinutes: 0,
        );
    }

    public function test_rechaza_una_fecha_de_inicio_invalida(): void
    {
        $this->expectException(InvalidAppointmentException::class);

        $this->scheduler->schedule(
            patientId: 1,
            dentistId: 2,
            startsAt: 'no es una fecha',
            durationMinutes: 30,
        );
    }

    public function test_elimina_tratamientos_duplicados(): void
    {
        $appointment = $this->scheduler->schedule(
            patientId: 1,
            dentistId: 2,
            startsAt: '2026-06-23 10:00',
            durationMinutes: 30,
            treatmentIds: [5, 5, 8, 8, 8],
        );

        $this->assertSame([5, 8], $appointment->treatmentIds);
    }
}