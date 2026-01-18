<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_number' => $this->registration_number,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'color' => $this->color,
            'vin' => $this->vin,
            'engine_number' => $this->engine_number,
            'fuel_type' => $this->fuel_type,
            'vehicle_type' => $this->vehicle_type,
            'seating_capacity' => $this->seating_capacity,
            'purchase_price' => $this->purchase_price,
            'purchase_date' => $this->purchase_date?->format('Y-m-d'),
            'registration_date' => $this->registration_date?->format('Y-m-d'),
            'insurance_expiry' => $this->insurance_expiry?->format('Y-m-d'),
            'current_mileage' => $this->current_mileage,
            'status' => $this->status,
            'notes' => $this->notes,
            'total_expenses' => $this->total_expenses,
            'total_fuel_cost' => $this->total_fuel_cost,
            'total_maintenance_cost' => $this->total_maintenance_cost,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

