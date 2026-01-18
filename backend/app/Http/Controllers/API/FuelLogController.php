<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFuelLogRequest;
use App\Http\Resources\FuelLogResource;
use App\Models\FuelLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FuelLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = FuelLog::with(['vehicle', 'driver', 'trip']);

            if ($request->user()->isDriver()) {
                $query->where('driver_id', $request->user()->id);
            }

            if ($request->has('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->has('date_from')) {
                $query->where('fuel_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('fuel_date', '<=', $request->date_to);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $fuelLogs = $query->orderBy('fuel_date', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => FuelLogResource::collection($fuelLogs),
                'meta' => [
                    'current_page' => $fuelLogs->currentPage(),
                    'last_page' => $fuelLogs->lastPage(),
                    'per_page' => $fuelLogs->perPage(),
                    'total' => $fuelLogs->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching fuel logs', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch fuel logs',
            ], 500);
        }
    }

    public function store(StoreFuelLogRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $validated['driver_id'] = $request->user()->id;
            $validated['total_cost'] = $validated['quantity_liters'] * $validated['cost_per_liter'];

            $fuelLog = FuelLog::create($validated);

            // Log activity
            \App\Services\ActivityLogService::logCreate($fuelLog, $request->user());

            // Clear cache
            Cache::forget('fuel_logs.recent');
            Cache::forget('fuel_logs.total_cost');

            return response()->json([
                'success' => true,
                'message' => 'Fuel log created successfully',
                'data' => new FuelLogResource($fuelLog->load(['vehicle', 'driver', 'trip'])),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating fuel log', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create fuel log',
            ], 500);
        }
    }

    public function show(FuelLog $fuelLog): JsonResponse
    {
        try {
            $fuelLog->load(['vehicle', 'driver', 'trip']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($fuelLog, request()->user());
            
            return response()->json([
                'success' => true,
                'data' => new FuelLogResource($fuelLog),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching fuel log', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch fuel log',
            ], 500);
        }
    }

    public function update(Request $request, FuelLog $fuelLog): JsonResponse
    {
        try {
            $oldValues = $fuelLog->toArray();
            
            $validated = $request->validate([
                'vehicle_id' => 'sometimes|exists:vehicles,id',
                'trip_id' => 'nullable|exists:trips,id',
                'fuel_date' => 'sometimes|date|before_or_equal:today',
                'quantity_liters' => 'sometimes|numeric|min:0.01|max:9999.99',
                'cost_per_liter' => 'sometimes|numeric|min:0|max:999.99',
                'odometer_reading' => 'sometimes|integer|min:0',
                'fuel_station' => 'nullable|string|max:255',
                'notes' => 'nullable|string|max:1000',
            ]);

            if (isset($validated['quantity_liters']) || isset($validated['cost_per_liter'])) {
                $quantity = $validated['quantity_liters'] ?? $fuelLog->quantity_liters;
                $costPerLiter = $validated['cost_per_liter'] ?? $fuelLog->cost_per_liter;
                $validated['total_cost'] = $quantity * $costPerLiter;
            }

            $fuelLog->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($fuelLog, $oldValues, $fuelLog->toArray(), $request->user());

            // Clear cache
            Cache::forget('fuel_logs.recent');
            Cache::forget('fuel_logs.total_cost');

            return response()->json([
                'success' => true,
                'message' => 'Fuel log updated successfully',
                'data' => new FuelLogResource($fuelLog->load(['vehicle', 'driver', 'trip'])),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating fuel log', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update fuel log',
            ], 500);
        }
    }

    public function destroy(FuelLog $fuelLog): JsonResponse
    {
        try {
            // Log activity
            \App\Services\ActivityLogService::logDelete($fuelLog, request()->user());
            
            $fuelLog->delete();

            // Clear cache
            Cache::forget('fuel_logs.recent');
            Cache::forget('fuel_logs.total_cost');

            return response()->json([
                'success' => true,
                'message' => 'Fuel log deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting fuel log', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete fuel log',
            ], 500);
        }
    }
}
