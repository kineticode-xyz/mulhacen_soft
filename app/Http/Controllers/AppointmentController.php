<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            'data' => $this->transform($appointment),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);

        $appointments = Appointment::query()
            ->with('treatments')
            ->whereDate('starts_at', $validated['date'])
            ->orderBy('starts_at')
            ->get();

        return response()->json([
            'message' => 'Citas del día ' . $validated['date'] . '.',
            'data' => $appointments->map(fn (Appointment $a) => $this->transform($a)),
        ]);
    }

    private function transform(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'starts_at' => $appointment->starts_at->format('Y-m-d H:i'),
            'ends_at' => $appointment->ends_at->format('Y-m-d H:i'),
            'dentist_id' => $appointment->dentist_id,
            'patient_id' => $appointment->patient_id,
            'treatment_ids' => $appointment->treatments->pluck('id'),
            'reason' => $appointment->reason,
        ];
    }
}