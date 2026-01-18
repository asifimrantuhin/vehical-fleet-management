<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'assigned_to' => $this->assigned_to,
            'maintenance_number' => $this->maintenance_number,
            'type' => $this->type,
            'service_type' => $this->service_type,
            'scheduled_date' => $this->scheduled_date?->format('Y-m-d'),
            'completed_date' => $this->completed_date?->format('Y-m-d'),
            'odometer_reading' => $this->odometer_reading,
            'description' => $this->description,
            'cost' => $this->cost,
            'service_provider' => $this->service_provider,
            'status' => $this->status,
            'notes' => $this->notes,
            'vehicle' => $this->whenLoaded('vehicle', function () {
                return [
                    'id' => $this->vehicle->id,
                    'registration_number' => $this->vehicle->registration_number,
                ];
            }),
            'assignedTo' => $this->whenLoaded('assignedTo', function () {
                return [
                    'id' => $this->assignedTo->id,
                    'name' => $this->assignedTo->name,
                ];
            }),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

