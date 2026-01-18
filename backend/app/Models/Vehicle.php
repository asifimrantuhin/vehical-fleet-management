<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'registration_number',
        'make',
        'model',
        'year',
        'color',
        'vin',
        'engine_number',
        'fuel_type',
        'vehicle_type',
        'seating_capacity',
        'purchase_price',
        'purchase_date',
        'registration_date',
        'insurance_expiry',
        'current_mileage',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'purchase_price' => 'decimal:2',
            'purchase_date' => 'date',
            'registration_date' => 'date',
            'insurance_expiry' => 'date',
            'current_mileage' => 'integer',
            'seating_capacity' => 'integer',
        ];
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function maintenances()
    {
        return $this->hasMany(Maintenance::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function fuelLogs()
    {
        return $this->hasMany(FuelLog::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function getTotalExpensesAttribute()
    {
        return $this->expenses()->sum('amount');
    }

    public function getTotalFuelCostAttribute()
    {
        return $this->fuelLogs()->sum('total_cost');
    }

    public function getTotalMaintenanceCostAttribute()
    {
        return $this->maintenances()->where('status', 'completed')->sum('cost');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isInsuranceExpired(): bool
    {
        return $this->insurance_expiry && $this->insurance_expiry < now();
    }

    public function isInsuranceExpiringSoon(int $days = 30): bool
    {
        if (!$this->insurance_expiry) {
            return false;
        }
        return $this->insurance_expiry <= now()->addDays($days) && !$this->isInsuranceExpired();
    }
}

