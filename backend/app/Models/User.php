<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'license_number',
        'license_expiry',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'license_expiry' => 'date',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isFleetManager(): bool
    {
        return $this->role === 'fleet_manager';
    }

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isAccountant(): bool
    {
        return $this->role === 'accountant';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }

    public function fuelLogs()
    {
        return $this->hasMany(FuelLog::class, 'driver_id');
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->permissions()->where('slug', $permission)->exists();
    }

    public function isLicenseExpired(): bool
    {
        return $this->license_expiry && $this->license_expiry < now();
    }

    public function isLicenseExpiringSoon(int $days = 30): bool
    {
        if (!$this->license_expiry) {
            return false;
        }
        return $this->license_expiry <= now()->addDays($days) && !$this->isLicenseExpired();
    }
}

