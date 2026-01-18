<?php

namespace App\Jobs;

use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\MaintenanceReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendMaintenanceReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        try {
            // Get maintenances scheduled for tomorrow
            $tomorrow = now()->addDay()->format('Y-m-d');
            $maintenances = Maintenance::where('scheduled_date', $tomorrow)
                ->where('status', 'scheduled')
                ->with(['vehicle', 'assignedTo'])
                ->get();

            foreach ($maintenances as $maintenance) {
                // Notify assigned user or fleet managers
                if ($maintenance->assignedTo) {
                    $maintenance->assignedTo->notify(new MaintenanceReminder($maintenance));
                } else {
                    // Notify all fleet managers and admins
                    $users = User::whereIn('role', ['admin', 'fleet_manager'])
                        ->where('is_active', true)
                        ->get();

                    foreach ($users as $user) {
                        $user->notify(new MaintenanceReminder($maintenance));
                    }
                }
            }

            Log::info('Maintenance reminders sent', ['count' => $maintenances->count()]);
        } catch (\Exception $e) {
            Log::error('Error sending maintenance reminders', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}

