<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreFuelLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'required|exists:vehicles,id',
            'trip_id' => 'nullable|exists:trips,id',
            'fuel_date' => 'required|date|before_or_equal:today',
            'quantity_liters' => 'required|numeric|min:0.01|max:9999.99',
            'cost_per_liter' => 'required|numeric|min:0|max:999.99',
            'odometer_reading' => 'required|integer|min:0',
            'fuel_station' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Vehicle is required.',
            'vehicle_id.exists' => 'Selected vehicle does not exist.',
            'fuel_date.required' => 'Fuel date is required.',
            'quantity_liters.required' => 'Quantity is required.',
            'quantity_liters.numeric' => 'Quantity must be a number.',
            'quantity_liters.min' => 'Quantity must be greater than 0.',
            'cost_per_liter.required' => 'Cost per liter is required.',
            'cost_per_liter.numeric' => 'Cost per liter must be a number.',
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

