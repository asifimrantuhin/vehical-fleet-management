<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = ActivityLog::with('user');

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->has('model_type')) {
                $query->where('model_type', $request->model_type);
            }

            if ($request->has('model_id')) {
                $query->where('model_id', $request->model_id);
            }

            if ($request->has('action')) {
                $query->where('action', $request->action);
            }

            if ($request->has('date_from')) {
                $query->where('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('created_at', '<=', $request->date_to);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $logs = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $logs->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'user' => $log->user ? [
                            'id' => $log->user->id,
                            'name' => $log->user->name,
                            'email' => $log->user->email,
                        ] : null,
                        'action' => $log->action,
                        'model_type' => $log->model_type,
                        'model_id' => $log->model_id,
                        'description' => $log->description,
                        'old_values' => $log->old_values,
                        'new_values' => $log->new_values,
                        'ip_address' => $log->ip_address,
                        'created_at' => $log->created_at->toDateTimeString(),
                    ];
                }),
                'meta' => [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching activity logs', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch activity logs',
            ], 500);
        }
    }

    public function show(ActivityLog $activityLog): JsonResponse
    {
        try {
            $activityLog->load('user');

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $activityLog->id,
                    'user' => $activityLog->user ? [
                        'id' => $activityLog->user->id,
                        'name' => $activityLog->user->name,
                        'email' => $activityLog->user->email,
                    ] : null,
                    'action' => $activityLog->action,
                    'model_type' => $activityLog->model_type,
                    'model_id' => $activityLog->model_id,
                    'description' => $activityLog->description,
                    'old_values' => $activityLog->old_values,
                    'new_values' => $activityLog->new_values,
                    'ip_address' => $activityLog->ip_address,
                    'user_agent' => $activityLog->user_agent,
                    'created_at' => $activityLog->created_at->toDateTimeString(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching activity log', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch activity log',
            ], 500);
        }
    }
}

