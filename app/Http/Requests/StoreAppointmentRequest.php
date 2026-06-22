<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patients,id',
            'dentist_id' => 'required|integer|exists:dentists,id',
            'starts_at' => 'required|date_format:Y-m-d H:i',
            'duration_minutes' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:255',
            'treatment_ids' => 'required|array|min:1',
            'treatment_ids.*' => 'integer|exists:treatments,id',
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => 'El paciente es obligatorio.',
            'patient_id.exists' => 'El paciente indicado no existe.',
            'dentist_id.required' => 'El dentista es obligatorio.',
            'dentist_id.exists' => 'El dentista indicado no existe.',
            'starts_at.required' => 'La fecha y hora de inicio son obligatorias.',
            'starts_at.date_format' => 'La fecha y hora deben tener el formato Y-m-d H:i (por ejemplo 2026-06-23 10:00).',
            'duration_minutes.required' => 'La duración es obligatoria.',
            'duration_minutes.min' => 'La duración debe ser de al menos 1 minuto.',
            'treatment_ids.required' => 'Debe indicar al menos un tratamiento.',
            'treatment_ids.array' => 'Los tratamientos deben enviarse como una lista.',
            'treatment_ids.*.exists' => 'Uno o más tratamientos indicados no existen.',
        ];
    }
}