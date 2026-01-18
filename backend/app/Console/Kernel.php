<?php

namespace App\Console;

use App\Jobs\SendMaintenanceReminders;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Send maintenance reminders daily at 9 AM
        $schedule->job(new SendMaintenanceReminders)->dailyAt('09:00');

        // Check document expiry daily at 8 AM
        $schedule->job(new \App\Jobs\CheckDocumentExpiryJob)->dailyAt('08:00');

        // Check license expiry daily at 8 AM
        $schedule->job(new \App\Jobs\CheckLicenseExpiryJob)->dailyAt('08:00');

        // Clear expired cache daily
        $schedule->command('cache:clear')->daily();

        // Run queue worker (if using database queue)
        $schedule->command('queue:work --stop-when-empty')->everyMinute();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

