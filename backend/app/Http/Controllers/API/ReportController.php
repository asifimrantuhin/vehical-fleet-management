<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\Maintenance;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        try {
            $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
            $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

            $cacheKey = "dashboard.stats.{$dateFrom}.{$dateTo}";

            $stats = Cache::remember($cacheKey, 3600, function () use ($dateFrom, $dateTo) {
                return [
                    'total_vehicles' => Vehicle::count(),
                    'active_vehicles' => Vehicle::where('status', 'active')->count(),
                    'maintenance_vehicles' => Vehicle::where('status', 'maintenance')->count(),
                    'total_trips' => Trip::whereBetween('trip_date', [$dateFrom, $dateTo])->count(),
                    'completed_trips' => Trip::whereBetween('trip_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')->count(),
                    'in_progress_trips' => Trip::whereBetween('trip_date', [$dateFrom, $dateTo])
                        ->where('status', 'in_progress')->count(),
                    'total_expenses' => Expense::whereBetween('expense_date', [$dateFrom, $dateTo])
                        ->sum('amount'),
                    'fuel_expenses' => Expense::whereBetween('expense_date', [$dateFrom, $dateTo])
                        ->where('category', 'fuel')->sum('amount'),
                    'maintenance_expenses' => Maintenance::whereBetween('scheduled_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')->sum('cost'),
                    'total_distance' => Trip::whereBetween('trip_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')->sum('distance_km'),
                    'total_fuel_cost' => FuelLog::whereBetween('fuel_date', [$dateFrom, $dateTo])
                        ->sum('total_cost'),
                    'total_fuel_quantity' => FuelLog::whereBetween('fuel_date', [$dateFrom, $dateTo])
                        ->sum('quantity_liters'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $stats,
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching dashboard stats', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch dashboard statistics',
            ], 500);
        }
    }

    public function vehicleReport(Request $request, Vehicle $vehicle): JsonResponse
    {
        try {
            $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
            $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

            $cacheKey = "vehicle.report.{$vehicle->id}.{$dateFrom}.{$dateTo}";

            $report = Cache::remember($cacheKey, 1800, function () use ($vehicle, $dateFrom, $dateTo) {
                return [
                    'vehicle' => [
                        'id' => $vehicle->id,
                        'registration_number' => $vehicle->registration_number,
                        'make' => $vehicle->make,
                        'model' => $vehicle->model,
                        'current_mileage' => $vehicle->current_mileage,
                    ],
                    'trips' => $vehicle->trips()
                        ->whereBetween('trip_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')
                        ->count(),
                    'total_distance' => $vehicle->trips()
                        ->whereBetween('trip_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')
                        ->sum('distance_km'),
                    'total_expenses' => $vehicle->expenses()
                        ->whereBetween('expense_date', [$dateFrom, $dateTo])
                        ->sum('amount'),
                    'fuel_cost' => $vehicle->fuelLogs()
                        ->whereBetween('fuel_date', [$dateFrom, $dateTo])
                        ->sum('total_cost'),
                    'fuel_quantity' => $vehicle->fuelLogs()
                        ->whereBetween('fuel_date', [$dateFrom, $dateTo])
                        ->sum('quantity_liters'),
                    'maintenance_cost' => $vehicle->maintenances()
                        ->whereBetween('scheduled_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')
                        ->sum('cost'),
                    'maintenance_count' => $vehicle->maintenances()
                        ->whereBetween('scheduled_date', [$dateFrom, $dateTo])
                        ->where('status', 'completed')
                        ->count(),
                    'fuel_efficiency' => $this->calculateFuelEfficiency($vehicle, $dateFrom, $dateTo),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $report,
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching vehicle report', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch vehicle report',
            ], 500);
        }
    }

    public function expenseReport(Request $request): JsonResponse
    {
        try {
            $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
            $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

            $cacheKey = "expense.report.{$dateFrom}.{$dateTo}";

            $expenses = Cache::remember($cacheKey, 1800, function () use ($dateFrom, $dateTo) {
                return Expense::select('category', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
                    ->whereBetween('expense_date', [$dateFrom, $dateTo])
                    ->groupBy('category')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'category' => $item->category,
                            'total' => (float) $item->total,
                            'count' => (int) $item->count,
                        ];
                    });
            });

            return response()->json([
                'success' => true,
                'data' => $expenses,
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching expense report', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch expense report',
            ], 500);
        }
    }

    protected function calculateFuelEfficiency(Vehicle $vehicle, string $dateFrom, string $dateTo): float
    {
        $fuelLogs = $vehicle->fuelLogs()
            ->whereBetween('fuel_date', [$dateFrom, $dateTo])
            ->orderBy('fuel_date', 'asc')
            ->orderBy('odometer_reading', 'asc')
            ->get();

        if ($fuelLogs->count() < 2) {
            return 0;
        }

        $totalFuel = $fuelLogs->sum('quantity_liters');
        $firstReading = $fuelLogs->first()->odometer_reading;
        $lastReading = $fuelLogs->last()->odometer_reading;
        $totalDistance = $lastReading - $firstReading;

        if ($totalFuel <= 0 || $totalDistance <= 0) {
            return 0;
        }

        return round($totalDistance / $totalFuel, 2); // km per liter
    }
}
