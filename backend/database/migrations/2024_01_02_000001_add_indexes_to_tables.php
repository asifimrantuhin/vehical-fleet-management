<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add indexes to vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            $table->index('status');
            $table->index('vehicle_type');
            $table->index('fuel_type');
            $table->index('created_at');
        });

        // Add indexes to trips table
        Schema::table('trips', function (Blueprint $table) {
            $table->index('vehicle_id');
            $table->index('driver_id');
            $table->index('trip_date');
            $table->index('status');
            $table->index(['trip_date', 'status']);
            $table->index('created_at');
        });

        // Add indexes to maintenances table
        Schema::table('maintenances', function (Blueprint $table) {
            $table->index('vehicle_id');
            $table->index('status');
            $table->index('scheduled_date');
            $table->index('type');
            $table->index(['vehicle_id', 'status']);
        });

        // Add indexes to expenses table
        Schema::table('expenses', function (Blueprint $table) {
            $table->index('vehicle_id');
            $table->index('trip_id');
            $table->index('category');
            $table->index('expense_date');
            $table->index('created_by');
            $table->index(['vehicle_id', 'expense_date']);
        });

        // Add indexes to fuel_logs table
        Schema::table('fuel_logs', function (Blueprint $table) {
            $table->index('vehicle_id');
            $table->index('driver_id');
            $table->index('fuel_date');
            $table->index('trip_id');
            $table->index(['vehicle_id', 'fuel_date']);
        });

        // Add indexes to users table
        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
            $table->index('is_active');
            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['vehicle_type']);
            $table->dropIndex(['fuel_type']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id']);
            $table->dropIndex(['driver_id']);
            $table->dropIndex(['trip_date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['trip_date', 'status']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['scheduled_date']);
            $table->dropIndex(['type']);
            $table->dropIndex(['vehicle_id', 'status']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id']);
            $table->dropIndex(['trip_id']);
            $table->dropIndex(['category']);
            $table->dropIndex(['expense_date']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['vehicle_id', 'expense_date']);
        });

        Schema::table('fuel_logs', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id']);
            $table->dropIndex(['driver_id']);
            $table->dropIndex(['fuel_date']);
            $table->dropIndex(['trip_id']);
            $table->dropIndex(['vehicle_id', 'fuel_date']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['role', 'is_active']);
        });
    }
};

