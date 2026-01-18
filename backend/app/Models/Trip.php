<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trip extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'trip_number',
        'trip_date',
        'start_time',
        'end_time',
        'origin_address',
        'origin_latitude',
        'origin_longitude',
        'destination_address',
        'destination_latitude',
        'destination_longitude',
        'odometer_start',
        'odometer_end',
        'distance_km',
        'duration_minutes',
        'status',
        'purpose',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'trip_date' => 'date',
            'origin_latitude' => 'decimal:8',
            'origin_longitude' => 'decimal:8',
            'destination_latitude' => 'decimal:8',
            'destination_longitude' => 'decimal:8',
            'odometer_start' => 'integer',
            'odometer_end' => 'integer',
            'distance_km' => 'integer',
            'duration_minutes' => 'integer',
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

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function fuelLogs()
    {
        return $this->hasMany(FuelLog::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function getTotalExpensesAttribute()
    {
        return $this->expenses()->sum('amount');
    }
}

