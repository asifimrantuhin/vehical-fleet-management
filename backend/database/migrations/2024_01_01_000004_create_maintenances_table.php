<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');
            $table->string('maintenance_number')->unique();
            $table->enum('type', ['routine', 'repair', 'inspection', 'emergency'])->default('routine');
            $table->enum('service_type', ['oil_change', 'tire_rotation', 'brake_service', 'engine_repair', 'battery_replacement', 'other'])->nullable();
            $table->date('scheduled_date');
            $table->date('completed_date')->nullable();
            $table->integer('odometer_reading')->default(0);
            $table->text('description')->nullable();
            $table->decimal('cost', 15, 2)->default(0);
            $table->string('service_provider')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};

