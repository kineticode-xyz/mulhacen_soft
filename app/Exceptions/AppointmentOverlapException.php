<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando el dentista ya tiene una cita que solapa con el horario
 * solicitado. A diferencia de InvalidAppointmentException (dominio puro,
 * datos invalidos), este conflicto solo se detecta consultando el estado
 * de la BD, por lo que vive en la capa de aplicacion y se mapea a HTTP 409.
 */
class AppointmentOverlapException extends RuntimeException
{
    public static function forDentist(): self
    {
        return new self('El dentista ya tiene una cita en ese horario.');
    }
}
