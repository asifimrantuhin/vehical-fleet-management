<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FuelLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'trip_id',
        'fuel_date',
        'quantity_liters',
        'cost_per_liter',
        'total_cost',
        'odometer_reading',
        'fuel_station',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'fuel_date' => 'date',
            'quantity_liters' => 'decimal:2',
            'cost_per_liter' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'odometer_reading' => 'integer',
        ];
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function calculateFuelEfficiency(int $previousOdometer): float
    {
        $distance = $this->odometer_reading - $previousOdometer;
        if ($distance <= 0 || $this->quantity_liters <= 0) {
            return 0;
        }
        return $distance / $this->quantity_liters;
    }
}

