<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isFleetManager());
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'required|exists:vehicles,id',
            'assigned_to' => 'nullable|exists:users,id',
            'type' => 'required|in:routine,repair,inspection,emergency',
            'service_type' => 'nullable|in:oil_change,tire_rotation,brake_service,engine_repair,battery_replacement,other',
            'scheduled_date' => 'required|date',
            'odometer_reading' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'cost' => 'nullable|numeric|min:0|max:999999.99',
            'service_provider' => 'nullable|string|max:255',
            'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Vehicle is required.',
            'vehicle_id.exists' => 'Selected vehicle does not exist.',
            'type.required' => 'Maintenance type is required.',
            'type.in' => 'Invalid maintenance type.',
            'scheduled_date.required' => 'Scheduled date is required.',
            'odometer_reading.required' => 'Odometer reading is required.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}

