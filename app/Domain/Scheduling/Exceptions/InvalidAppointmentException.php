<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\Exceptions;

use DomainException;

/**
 * Se lanza cuando los datos para crear una cita no son válidos.
 * Extiende DomainException (SPL nativa de PHP) para no acoplar
 * el dominio a ninguna excepción del framework.
 */
class InvalidAppointmentException extends DomainException
{
    public static function missingPatient(): self
    {
        return new self('El paciente es obligatorio para crear una cita.');
    }

    public static function missingDentist(): self
    {
        return new self('El dentista es obligatorio para crear una cita.');
    }

    public static function invalidDuration(): self
    {
        return new self('La duración debe ser un número de minutos mayor que cero.');
    }

    public static function invalidStart(): self
    {
        return new self('La fecha y hora de inicio no son válidas.');
    }
}