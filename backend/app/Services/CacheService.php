<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheService
{
    /**
     * Clear all cache related to a vehicle
     */
    public static function clearVehicleCache(int $vehicleId): void
    {
        Cache::forget("vehicles.{$vehicleId}");
        Cache::forget('vehicles.active');
        Cache::forget('vehicles.all');
        Cache::forget("vehicle.report.{$vehicleId}");
    }

    /**
     * Clear all cache related to trips
     */
    public static function clearTripCache(): void
    {
        Cache::forget('trips.active');
        Cache::forget('trips.recent');
        Cache::forget('trips.all');
    }

    /**
     * Clear all cache related to expenses
     */
    public static function clearExpenseCache(): void
    {
        Cache::forget('expenses.total');
        Cache::forget('expenses.by_category');
        Cache::forget('expenses.recent');
    }

    /**
     * Clear all cache related to maintenance
     */
    public static function clearMaintenanceCache(): void
    {
        Cache::forget('maintenances.scheduled');
        Cache::forget('maintenances.upcoming');
        Cache::forget('maintenances.all');
    }

    /**
     * Clear all cache related to fuel logs
     */
    public static function clearFuelLogCache(): void
    {
        Cache::forget('fuel_logs.recent');
        Cache::forget('fuel_logs.total_cost');
        Cache::forget('fuel_logs.all');
    }

    /**
     * Clear all dashboard cache
     */
    public static function clearDashboardCache(): void
    {
        Cache::forget('dashboard.stats');
        Cache::forget('dashboard.recent');
    }

    /**
     * Clear all cache
     */
    public static function clearAllCache(): void
    {
        self::clearVehicleCache(0);
        self::clearTripCache();
        self::clearExpenseCache();
        self::clearMaintenanceCache();
        self::clearFuelLogCache();
        self::clearDashboardCache();
    }
}

