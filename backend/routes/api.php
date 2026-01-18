<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ExpenseController;
use App\Http\Controllers\API\FuelLogController;
use App\Http\Controllers\API\MaintenanceController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\TripController;
use App\Http\Controllers\API\VehicleController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/password/reset-link', [\App\Http\Controllers\API\PasswordResetController::class, 'sendResetLink']);
Route::post('/password/reset', [\App\Http\Controllers\API\PasswordResetController::class, 'reset']);

// Protected routes with rate limiting
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // User Management (Admin/Fleet Manager only)
    Route::middleware(['role:admin,fleet_manager'])->group(function () {
        Route::apiResource('users', \App\Http\Controllers\API\UserController::class);
    });

    // Profile Management
    Route::prefix('profile')->group(function () {
        Route::get('/', [AuthController::class, 'user']);
        Route::put('/', [\App\Http\Controllers\API\UserController::class, 'updateProfile']);
        Route::post('/change-password', [\App\Http\Controllers\API\UserController::class, 'changePassword']);
    });

    // Vehicles
    Route::apiResource('vehicles', VehicleController::class);

    // Trips
    Route::apiResource('trips', TripController::class);

    // Maintenance
    Route::apiResource('maintenances', MaintenanceController::class);

    // Expenses
    Route::apiResource('expenses', ExpenseController::class);

    // Fuel Logs
    Route::apiResource('fuel-logs', FuelLogController::class);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
        Route::get('/vehicles/{vehicle}', [ReportController::class, 'vehicleReport']);
        Route::get('/expenses', [ReportController::class, 'expenseReport']);
    });

    // Export
    Route::prefix('export')->group(function () {
        Route::get('/vehicles', [\App\Http\Controllers\API\ExportController::class, 'exportVehicles']);
        Route::get('/trips', [\App\Http\Controllers\API\ExportController::class, 'exportTrips']);
        Route::get('/expenses', [\App\Http\Controllers\API\ExportController::class, 'exportExpenses']);
    });

    // Documents
    Route::apiResource('documents', \App\Http\Controllers\API\DocumentController::class);
    Route::get('/documents/{document}/download', [\App\Http\Controllers\API\DocumentController::class, 'download']);

    // Activity Logs (Admin only)
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/activity-logs', [\App\Http\Controllers\API\ActivityLogController::class, 'index']);
        Route::get('/activity-logs/{activityLog}', [\App\Http\Controllers\API\ActivityLogController::class, 'show']);
    });

    // Expiry Reports
    Route::prefix('reports')->group(function () {
        Route::get('/expiry/documents', [\App\Http\Controllers\API\ExpiryReportController::class, 'documents']);
        Route::get('/expiry/licenses', [\App\Http\Controllers\API\ExpiryReportController::class, 'licenses']);
        Route::get('/expiry/insurance', [\App\Http\Controllers\API\ExpiryReportController::class, 'insurance']);
    });
});
