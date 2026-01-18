<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Vehicle::query();

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('vehicle_type')) {
                $query->where('vehicle_type', $request->vehicle_type);
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('registration_number', 'like', "%{$search}%")
                      ->orWhere('make', 'like', "%{$search}%")
                      ->orWhere('model', 'like', "%{$search}%");
                });
            }

            $perPage = min($request->get('per_page', 15), 100); // Limit max per page
            $vehicles = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => VehicleResource::collection($vehicles),
                'meta' => [
                    'current_page' => $vehicles->currentPage(),
                    'last_page' => $vehicles->lastPage(),
                    'per_page' => $vehicles->perPage(),
                    'total' => $vehicles->total(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch vehicles',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        try {
            $vehicle = Vehicle::create($request->validated());

            // Log activity
            \App\Services\ActivityLogService::logCreate($vehicle, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Vehicle created successfully',
                'data' => new VehicleResource($vehicle),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create vehicle',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        try {
            $vehicle->load(['trips', 'maintenances', 'expenses', 'fuelLogs']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($vehicle, request()->user());

            return response()->json([
                'success' => true,
                'data' => new VehicleResource($vehicle),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch vehicle',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        try {
            $oldValues = $vehicle->toArray();

            $validated = $request->validate([
                'registration_number' => 'sometimes|unique:vehicles,registration_number,' . $vehicle->id,
                'make' => 'sometimes|string|max:255',
                'model' => 'sometimes|string|max:255',
                'year' => 'sometimes|integer|min:1900|max:' . (date('Y') + 1),
                'color' => 'nullable|string|max:255',
                'vin' => 'nullable|unique:vehicles,vin,' . $vehicle->id,
                'engine_number' => 'nullable|string|max:255',
                'fuel_type' => 'sometimes|in:petrol,diesel,electric,hybrid,cng,lpg',
                'vehicle_type' => 'sometimes|in:car,truck,van,bus,motorcycle,other',
                'seating_capacity' => 'sometimes|integer|min:1|max:100',
                'purchase_price' => 'nullable|numeric|min:0|max:99999999.99',
                'purchase_date' => 'nullable|date|before_or_equal:today',
                'registration_date' => 'nullable|date|before_or_equal:today',
                'insurance_expiry' => 'nullable|date',
                'current_mileage' => 'nullable|integer|min:0',
                'status' => 'sometimes|in:active,maintenance,retired,sold',
                'notes' => 'nullable|string|max:1000',
            ]);

            $vehicle->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($vehicle, $oldValues, $vehicle->toArray(), $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Vehicle updated successfully',
                'data' => new VehicleResource($vehicle),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update vehicle',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        try {
            // Log activity
            \App\Services\ActivityLogService::logDelete($vehicle, request()->user());

            $vehicle->delete();

            return response()->json([
                'success' => true,
                'message' => 'Vehicle deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete vehicle',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}

