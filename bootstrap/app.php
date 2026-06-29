<?php

use App\Domain\Scheduling\Exceptions\InvalidAppointmentException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // El dominio (PHP puro) lanza InvalidAppointmentException, que no conoce HTTP.
        // Aqui, en el borde, la traducimos a ValidationException para devolver el mismo
        // formato (message + errors, HTTP 422) que el resto de errores de la API,
        // en lugar de propagarse como un 500 generico.
        $exceptions->render(function (InvalidAppointmentException $e) {
            throw ValidationException::withMessages([
                'appointment' => [$e->getMessage()],
            ]);
        });
    })->create();
