<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ExpiryReportController extends Controller
{
    public function documents(Request $request): JsonResponse
    {
        try {
            $days = $request->get('days', 30);
            
            $cacheKey = "expiry.report.documents.{$days}";

            $report = Cache::remember($cacheKey, 3600, function () use ($days) {
                $expiringDocuments = Document::where('expiry_date', '<=', now()->addDays($days))
                    ->where('expiry_date', '>=', now())
                    ->where('is_expired', false)
                    ->with(['vehicle', 'user'])
                    ->get();

                $expiredDocuments = Document::where('is_expired', true)
                    ->orWhere('expiry_date', '<', now())
                    ->with(['vehicle', 'user'])
                    ->get();

                return [
                    'expiring' => $expiringDocuments->map(function ($doc) {
                        return [
                            'id' => $doc->id,
                            'title' => $doc->title,
                            'category' => $doc->category,
                            'expiry_date' => $doc->expiry_date->format('Y-m-d'),
                            'days_until_expiry' => $doc->days_until_expiry,
                            'vehicle' => $doc->vehicle ? $doc->vehicle->registration_number : null,
                            'user' => $doc->user ? $doc->user->name : null,
                        ];
                    }),
                    'expired' => $expiredDocuments->map(function ($doc) {
                        return [
                            'id' => $doc->id,
                            'title' => $doc->title,
                            'category' => $doc->category,
                            'expiry_date' => $doc->expiry_date->format('Y-m-d'),
                            'days_expired' => abs($doc->days_until_expiry),
                            'vehicle' => $doc->vehicle ? $doc->vehicle->registration_number : null,
                            'user' => $doc->user ? $doc->user->name : null,
                        ];
                    }),
                    'summary' => [
                        'expiring_count' => $expiringDocuments->count(),
                        'expired_count' => $expiredDocuments->count(),
                        'total_count' => $expiringDocuments->count() + $expiredDocuments->count(),
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $report,
                'days' => $days,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching document expiry report', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch document expiry report',
            ], 500);
        }
    }

    public function licenses(Request $request): JsonResponse
    {
        try {
            $days = $request->get('days', 30);
            
            $cacheKey = "expiry.report.licenses.{$days}";

            $report = Cache::remember($cacheKey, 3600, function () use ($days) {
                $expiringLicenses = User::where('role', 'driver')
                    ->whereNotNull('license_expiry')
                    ->where('license_expiry', '<=', now()->addDays($days))
                    ->where('license_expiry', '>=', now())
                    ->where('is_active', true)
                    ->get();

                $expiredLicenses = User::where('role', 'driver')
                    ->whereNotNull('license_expiry')
                    ->where('license_expiry', '<', now())
                    ->where('is_active', true)
                    ->get();

                return [
                    'expiring' => $expiringLicenses->map(function ($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'license_number' => $user->license_number,
                            'expiry_date' => $user->license_expiry->format('Y-m-d'),
                            'days_until_expiry' => now()->diffInDays($user->license_expiry, false),
                        ];
                    }),
                    'expired' => $expiredLicenses->map(function ($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'license_number' => $user->license_number,
                            'expiry_date' => $user->license_expiry->format('Y-m-d'),
                            'days_expired' => abs(now()->diffInDays($user->license_expiry, false)),
                        ];
                    }),
                    'summary' => [
                        'expiring_count' => $expiringLicenses->count(),
                        'expired_count' => $expiredLicenses->count(),
                        'total_count' => $expiringLicenses->count() + $expiredLicenses->count(),
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $report,
                'days' => $days,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching license expiry report', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch license expiry report',
            ], 500);
        }
    }

    public function insurance(Request $request): JsonResponse
    {
        try {
            $days = $request->get('days', 30);
            
            $cacheKey = "expiry.report.insurance.{$days}";

            $report = Cache::remember($cacheKey, 3600, function () use ($days) {
                $expiringInsurance = Vehicle::whereNotNull('insurance_expiry')
                    ->where('insurance_expiry', '<=', now()->addDays($days))
                    ->where('insurance_expiry', '>=', now())
                    ->get();

                $expiredInsurance = Vehicle::whereNotNull('insurance_expiry')
                    ->where('insurance_expiry', '<', now())
                    ->get();

                return [
                    'expiring' => $expiringInsurance->map(function ($vehicle) {
                        return [
                            'id' => $vehicle->id,
                            'registration_number' => $vehicle->registration_number,
                            'make' => $vehicle->make,
                            'model' => $vehicle->model,
                            'expiry_date' => $vehicle->insurance_expiry->format('Y-m-d'),
                            'days_until_expiry' => now()->diffInDays($vehicle->insurance_expiry, false),
                        ];
                    }),
                    'expired' => $expiredInsurance->map(function ($vehicle) {
                        return [
                            'id' => $vehicle->id,
                            'registration_number' => $vehicle->registration_number,
                            'make' => $vehicle->make,
                            'model' => $vehicle->model,
                            'expiry_date' => $vehicle->insurance_expiry->format('Y-m-d'),
                            'days_expired' => abs(now()->diffInDays($vehicle->insurance_expiry, false)),
                        ];
                    }),
                    'summary' => [
                        'expiring_count' => $expiringInsurance->count(),
                        'expired_count' => $expiredInsurance->count(),
                        'total_count' => $expiringInsurance->count() + $expiredInsurance->count(),
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $report,
                'days' => $days,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching insurance expiry report', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch insurance expiry report',
            ], 500);
        }
    }
}

