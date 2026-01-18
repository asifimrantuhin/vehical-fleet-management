<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'trip_id' => $this->trip_id,
            'created_by' => $this->created_by,
            'category' => $this->category,
            'expense_number' => $this->expense_number,
            'expense_date' => $this->expense_date?->format('Y-m-d'),
            'amount' => $this->amount,
            'vendor' => $this->vendor,
            'description' => $this->description,
            'receipt_path' => $this->receipt_path ? url('storage/' . $this->receipt_path) : null,
            'payment_method' => $this->payment_method,
            'vehicle' => $this->whenLoaded('vehicle', function () {
                return [
                    'id' => $this->vehicle->id,
                    'registration_number' => $this->vehicle->registration_number,
                ];
            }),
            'trip' => $this->whenLoaded('trip', function () {
                return [
                    'id' => $this->trip->id,
                    'trip_number' => $this->trip->trip_number,
                ];
            }),
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return [
                    'id' => $this->createdBy->id,
                    'name' => $this->createdBy->name,
                ];
            }),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

