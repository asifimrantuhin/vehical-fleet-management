<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTripRequest;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use App\Services\GoogleMapsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TripController extends Controller
{
    protected $googleMapsService;

    public function __construct(GoogleMapsService $googleMapsService)
    {
        $this->googleMapsService = $googleMapsService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $query = Trip::with(['vehicle', 'driver']);

            if ($request->user()->isDriver()) {
                $query->where('driver_id', $request->user()->id);
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->has('driver_id') && !$request->user()->isDriver()) {
                $query->where('driver_id', $request->driver_id);
            }

            if ($request->has('date_from')) {
                $query->where('trip_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('trip_date', '<=', $request->date_to);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $trips = $query->orderBy('trip_date', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => TripResource::collection($trips),
                'meta' => [
                    'current_page' => $trips->currentPage(),
                    'last_page' => $trips->lastPage(),
                    'per_page' => $trips->perPage(),
                    'total' => $trips->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching trips', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch trips',
            ], 500);
        }
    }

    public function store(StoreTripRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $validated['trip_number'] = 'TRP-' . strtoupper(uniqid());

            // Get coordinates from Google Maps
            try {
                $originCoords = $this->googleMapsService->geocode($validated['origin_address']);
                $destCoords = $this->googleMapsService->geocode($validated['destination_address']);

                if ($originCoords) {
                    $validated['origin_latitude'] = $originCoords['lat'];
                    $validated['origin_longitude'] = $originCoords['lng'];
                }

                if ($destCoords) {
                    $validated['destination_latitude'] = $destCoords['lat'];
                    $validated['destination_longitude'] = $destCoords['lng'];
                }

                // Calculate distance and duration
                if ($originCoords && $destCoords) {
                    $route = $this->googleMapsService->getRoute(
                        $validated['origin_address'],
                        $validated['destination_address']
                    );

                    if ($route) {
                        $validated['distance_km'] = round($route['distance'] / 1000);
                        $validated['duration_minutes'] = round($route['duration'] / 60);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Google Maps API error', ['error' => $e->getMessage()]);
                // Continue without coordinates if API fails
            }

            $validated['status'] = 'scheduled';
            $trip = Trip::create($validated);

            // Log activity
            \App\Services\ActivityLogService::logCreate($trip, $request->user());

            // Clear cache
            Cache::forget('trips.active');
            Cache::forget('trips.recent');

            return response()->json([
                'success' => true,
                'message' => 'Trip created successfully',
                'data' => new TripResource($trip->load(['vehicle', 'driver'])),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating trip', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create trip',
            ], 500);
        }
    }

    public function show(Trip $trip): JsonResponse
    {
        try {
            $trip->load(['vehicle', 'driver', 'expenses', 'fuelLogs']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($trip, request()->user());
            
            return response()->json([
                'success' => true,
                'data' => new TripResource($trip),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching trip', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch trip',
            ], 500);
        }
    }

    public function update(Request $request, Trip $trip): JsonResponse
    {
        try {
            $oldValues = $trip->toArray();
            
            $validated = $request->validate([
                'vehicle_id' => 'sometimes|exists:vehicles,id',
                'driver_id' => 'sometimes|exists:users,id',
                'trip_date' => 'sometimes|date',
                'start_time' => 'sometimes|date_format:H:i',
                'end_time' => 'nullable|date_format:H:i',
                'origin_address' => 'sometimes|string|max:500',
                'destination_address' => 'sometimes|string|max:500',
                'odometer_start' => 'sometimes|integer|min:0',
                'odometer_end' => 'nullable|integer|min:0',
                'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled',
                'purpose' => 'nullable|string|max:1000',
                'notes' => 'nullable|string|max:1000',
            ]);

            // If updating addresses, recalculate coordinates and route
            if (isset($validated['origin_address']) || isset($validated['destination_address'])) {
                try {
                    $originAddress = $validated['origin_address'] ?? $trip->origin_address;
                    $destAddress = $validated['destination_address'] ?? $trip->destination_address;

                    $originCoords = $this->googleMapsService->geocode($originAddress);
                    $destCoords = $this->googleMapsService->geocode($destAddress);

                    if ($originCoords) {
                        $validated['origin_latitude'] = $originCoords['lat'];
                        $validated['origin_longitude'] = $originCoords['lng'];
                    }

                    if ($destCoords) {
                        $validated['destination_latitude'] = $destCoords['lat'];
                        $validated['destination_longitude'] = $destCoords['lng'];
                    }

                    if ($originCoords && $destCoords) {
                        $route = $this->googleMapsService->getRoute($originAddress, $destAddress);
                        if ($route) {
                            $validated['distance_km'] = round($route['distance'] / 1000);
                            $validated['duration_minutes'] = round($route['duration'] / 60);
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Google Maps API error on update', ['error' => $e->getMessage()]);
                }
            }

            // Update odometer if trip is completed
            if (isset($validated['status']) && $validated['status'] === 'completed' && isset($validated['odometer_end'])) {
                $trip->vehicle->update(['current_mileage' => $validated['odometer_end']]);
            }

            $trip->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($trip, $oldValues, $trip->toArray(), $request->user());

            // Clear cache
            Cache::forget('trips.active');
            Cache::forget('trips.recent');

            return response()->json([
                'success' => true,
                'message' => 'Trip updated successfully',
                'data' => new TripResource($trip->load(['vehicle', 'driver'])),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating trip', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update trip',
            ], 500);
        }
    }

    public function destroy(Trip $trip): JsonResponse
    {
        try {
            // Log activity
            \App\Services\ActivityLogService::logDelete($trip, request()->user());
            
            $trip->delete();

            // Clear cache
            Cache::forget('trips.active');
            Cache::forget('trips.recent');

            return response()->json([
                'success' => true,
                'message' => 'Trip deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting trip', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete trip',
            ], 500);
        }
    }
}
