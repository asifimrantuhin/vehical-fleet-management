<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isFleetManager());
    }

    public function rules(): array
    {
        return [
            'registration_number' => 'required|string|max:255|unique:vehicles,registration_number',
            'make' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'color' => 'nullable|string|max:255',
            'vin' => 'nullable|string|max:255|unique:vehicles,vin',
            'engine_number' => 'nullable|string|max:255',
            'fuel_type' => 'required|in:petrol,diesel,electric,hybrid,cng,lpg',
            'vehicle_type' => 'required|in:car,truck,van,bus,motorcycle,other',
            'seating_capacity' => 'required|integer|min:1|max:100',
            'purchase_price' => 'nullable|numeric|min:0|max:99999999.99',
            'purchase_date' => 'nullable|date|before_or_equal:today',
            'registration_date' => 'nullable|date|before_or_equal:today',
            'insurance_expiry' => 'nullable|date|after:today',
            'current_mileage' => 'nullable|integer|min:0',
            'status' => 'required|in:active,maintenance,retired,sold',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'registration_number.required' => 'Registration number is required.',
            'registration_number.unique' => 'This registration number already exists.',
            'make.required' => 'Vehicle make is required.',
            'model.required' => 'Vehicle model is required.',
            'year.required' => 'Year is required.',
            'year.min' => 'Year must be after 1900.',
            'year.max' => 'Year cannot be in the future.',
            'vin.unique' => 'This VIN already exists.',
            'fuel_type.required' => 'Fuel type is required.',
            'fuel_type.in' => 'Invalid fuel type.',
            'vehicle_type.required' => 'Vehicle type is required.',
            'vehicle_type.in' => 'Invalid vehicle type.',
            'seating_capacity.required' => 'Seating capacity is required.',
            'seating_capacity.min' => 'Seating capacity must be at least 1.',
            'status.required' => 'Status is required.',
            'status.in' => 'Invalid status.',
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

