<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@fleet.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Create fleet manager
        User::create([
            'name' => 'Fleet Manager',
            'email' => 'manager@fleet.com',
            'password' => Hash::make('password'),
            'role' => 'fleet_manager',
            'is_active' => true,
        ]);

        // Create driver
        User::create([
            'name' => 'Driver One',
            'email' => 'driver@fleet.com',
            'password' => Hash::make('password'),
            'role' => 'driver',
            'license_number' => 'DL123456',
            'license_expiry' => now()->addYear(),
            'is_active' => true,
        ]);

        // Create accountant
        User::create([
            'name' => 'Accountant',
            'email' => 'accountant@fleet.com',
            'password' => Hash::make('password'),
            'role' => 'accountant',
            'is_active' => true,
        ]);

        // Create sample vehicles
        Vehicle::create([
            'registration_number' => 'ABC-1234',
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2022,
            'color' => 'White',
            'vin' => '1HGBH41JXMN109186',
            'fuel_type' => 'petrol',
            'vehicle_type' => 'car',
            'seating_capacity' => 5,
            'current_mileage' => 15000,
            'status' => 'active',
        ]);

        Vehicle::create([
            'registration_number' => 'XYZ-5678',
            'make' => 'Ford',
            'model' => 'Transit',
            'year' => 2021,
            'color' => 'Blue',
            'vin' => '1FTFW1E88MFA12345',
            'fuel_type' => 'diesel',
            'vehicle_type' => 'van',
            'seating_capacity' => 3,
            'current_mileage' => 25000,
            'status' => 'active',
        ]);
    }
}

