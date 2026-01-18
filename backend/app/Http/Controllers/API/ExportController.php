<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExportController extends Controller
{
    public function exportVehicles(Request $request): JsonResponse
    {
        try {
            $vehicles = Vehicle::all();
            
            $data = $vehicles->map(function ($vehicle) {
                return [
                    'Registration Number' => $vehicle->registration_number,
                    'Make' => $vehicle->make,
                    'Model' => $vehicle->model,
                    'Year' => $vehicle->year,
                    'Fuel Type' => $vehicle->fuel_type,
                    'Vehicle Type' => $vehicle->vehicle_type,
                    'Status' => $vehicle->status,
                    'Current Mileage' => $vehicle->current_mileage,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'format' => 'json',
                'count' => $data->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error exporting vehicles', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to export vehicles',
            ], 500);
        }
    }

    public function exportTrips(Request $request): JsonResponse
    {
        try {
            $query = Trip::with(['vehicle', 'driver']);

            if ($request->has('date_from')) {
                $query->where('trip_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('trip_date', '<=', $request->date_to);
            }

            $trips = $query->get();

            $data = $trips->map(function ($trip) {
                return [
                    'Trip Number' => $trip->trip_number,
                    'Date' => $trip->trip_date->format('Y-m-d'),
                    'Vehicle' => $trip->vehicle->registration_number ?? 'N/A',
                    'Driver' => $trip->driver->name ?? 'N/A',
                    'Origin' => $trip->origin_address,
                    'Destination' => $trip->destination_address,
                    'Distance (km)' => $trip->distance_km,
                    'Status' => $trip->status,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'format' => 'json',
                'count' => $data->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error exporting trips', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to export trips',
            ], 500);
        }
    }

    public function exportExpenses(Request $request): JsonResponse
    {
        try {
            $query = Expense::with(['vehicle', 'createdBy']);

            if ($request->has('date_from')) {
                $query->where('expense_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('expense_date', '<=', $request->date_to);
            }

            $expenses = $query->get();

            $data = $expenses->map(function ($expense) {
                return [
                    'Expense Number' => $expense->expense_number,
                    'Date' => $expense->expense_date->format('Y-m-d'),
                    'Category' => $expense->category,
                    'Amount' => $expense->amount,
                    'Vehicle' => $expense->vehicle->registration_number ?? 'N/A',
                    'Vendor' => $expense->vendor ?? 'N/A',
                    'Payment Method' => $expense->payment_method,
                    'Description' => $expense->description,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'format' => 'json',
                'count' => $data->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error exporting expenses', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to export expenses',
            ], 500);
        }
    }
}

