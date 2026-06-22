<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
    ) {
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = $this->service->create($request->validated());

        $appointment->load('treatments');

        return response()->json([
            'message' => 'Cita creada correctamente.',
            'data' => [
                'id' => $appointment->id,
                'starts_at' => $appointment->starts_at->format('Y-m-d H:i'),
                'ends_at' => $appointment->ends_at->format('Y-m-d H:i'),
                'dentist_id' => $appointment->dentist_id,
                'patient_id' => $appointment->patient_id,
                'treatment_ids' => $appointment->treatments->pluck('id'),
                'reason' => $appointment->reason,
            ],
        ], 201);
    }
}