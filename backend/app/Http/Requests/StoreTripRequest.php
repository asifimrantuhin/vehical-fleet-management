<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isFleetManager());
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:users,id',
            'trip_date' => 'required|date|before_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'origin_address' => 'required|string|max:500',
            'destination_address' => 'required|string|max:500',
            'odometer_start' => 'required|integer|min:0',
            'purpose' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Vehicle is required.',
            'vehicle_id.exists' => 'Selected vehicle does not exist.',
            'driver_id.required' => 'Driver is required.',
            'driver_id.exists' => 'Selected driver does not exist.',
            'trip_date.required' => 'Trip date is required.',
            'trip_date.date' => 'Trip date must be a valid date.',
            'origin_address.required' => 'Origin address is required.',
            'destination_address.required' => 'Destination address is required.',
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

