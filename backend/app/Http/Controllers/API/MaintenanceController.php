<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaintenanceRequest;
use App\Http\Resources\MaintenanceResource;
use App\Models\Maintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MaintenanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Maintenance::with(['vehicle', 'assignedTo']);

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('date_from')) {
                $query->where('scheduled_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('scheduled_date', '<=', $request->date_to);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $maintenances = $query->orderBy('scheduled_date', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => MaintenanceResource::collection($maintenances),
                'meta' => [
                    'current_page' => $maintenances->currentPage(),
                    'last_page' => $maintenances->lastPage(),
                    'per_page' => $maintenances->perPage(),
                    'total' => $maintenances->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching maintenances', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch maintenance records',
            ], 500);
        }
    }

    public function store(StoreMaintenanceRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $validated['maintenance_number'] = 'MNT-' . strtoupper(uniqid());
            $validated['status'] = $validated['status'] ?? 'scheduled';

            $maintenance = Maintenance::create($validated);

            // Log activity
            \App\Services\ActivityLogService::logCreate($maintenance, $request->user());

            // Clear cache
            Cache::forget('maintenances.scheduled');
            Cache::forget('maintenances.upcoming');

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record created successfully',
                'data' => new MaintenanceResource($maintenance->load(['vehicle', 'assignedTo'])),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating maintenance', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create maintenance record',
            ], 500);
        }
    }

    public function show(Maintenance $maintenance): JsonResponse
    {
        try {
            $maintenance->load(['vehicle', 'assignedTo']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($maintenance, request()->user());
            
            return response()->json([
                'success' => true,
                'data' => new MaintenanceResource($maintenance),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching maintenance', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch maintenance record',
            ], 500);
        }
    }

    public function update(Request $request, Maintenance $maintenance): JsonResponse
    {
        try {
            $oldValues = $maintenance->toArray();
            
            $validated = $request->validate([
                'vehicle_id' => 'sometimes|exists:vehicles,id',
                'assigned_to' => 'nullable|exists:users,id',
                'type' => 'sometimes|in:routine,repair,inspection,emergency',
                'service_type' => 'nullable|in:oil_change,tire_rotation,brake_service,engine_repair,battery_replacement,other',
                'scheduled_date' => 'sometimes|date',
                'completed_date' => 'nullable|date',
                'odometer_reading' => 'sometimes|integer|min:0',
                'description' => 'nullable|string|max:1000',
                'cost' => 'nullable|numeric|min:0|max:999999.99',
                'service_provider' => 'nullable|string|max:255',
                'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled',
                'notes' => 'nullable|string|max:1000',
            ]);

            $maintenance->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($maintenance, $oldValues, $maintenance->toArray(), $request->user());

            // Clear cache
            Cache::forget('maintenances.scheduled');
            Cache::forget('maintenances.upcoming');

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record updated successfully',
                'data' => new MaintenanceResource($maintenance->load(['vehicle', 'assignedTo'])),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating maintenance', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update maintenance record',
            ], 500);
        }
    }

    public function destroy(Maintenance $maintenance): JsonResponse
    {
        try {
            // Log activity
            \App\Services\ActivityLogService::logDelete($maintenance, request()->user());
            
            $maintenance->delete();

            // Clear cache
            Cache::forget('maintenances.scheduled');
            Cache::forget('maintenances.upcoming');

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting maintenance', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete maintenance record',
            ], 500);
        }
    }
}
