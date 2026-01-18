<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\LicenseExpiryReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckLicenseExpiryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        try {
            // Check licenses expiring in 30 days
            $users30Days = User::where('role', 'driver')
                ->whereNotNull('license_expiry')
                ->where('license_expiry', '<=', now()->addDays(30))
                ->where('license_expiry', '>', now()->addDays(29))
                ->where('is_active', true)
                ->get();

            // Check licenses expiring in 15 days
            $users15Days = User::where('role', 'driver')
                ->whereNotNull('license_expiry')
                ->where('license_expiry', '<=', now()->addDays(15))
                ->where('license_expiry', '>', now()->addDays(14))
                ->where('is_active', true)
                ->get();

            // Check licenses expiring in 7 days
            $users7Days = User::where('role', 'driver')
                ->whereNotNull('license_expiry')
                ->where('license_expiry', '<=', now()->addDays(7))
                ->where('license_expiry', '>', now()->addDays(6))
                ->where('is_active', true)
                ->get();

            // Check expired licenses
            $expiredUsers = User::where('role', 'driver')
                ->whereNotNull('license_expiry')
                ->where('license_expiry', '<', now())
                ->where('is_active', true)
                ->get();

            // Notify about expiring licenses
            $this->notifyAboutExpiringLicenses($users30Days, 30);
            $this->notifyAboutExpiringLicenses($users15Days, 15);
            $this->notifyAboutExpiringLicenses($users7Days, 7);
            $this->notifyAboutExpiredLicenses($expiredUsers);

            // Also notify admins and fleet managers
            $admins = User::whereIn('role', ['admin', 'fleet_manager'])
                ->where('is_active', true)
                ->get();

            foreach ($admins as $admin) {
                if ($users30Days->count() > 0 || $users15Days->count() > 0 || $users7Days->count() > 0 || $expiredUsers->count() > 0) {
                    // Notify admins about expiring licenses
                }
            }

            Log::info('License expiry check completed', [
                '30_days' => $users30Days->count(),
                '15_days' => $users15Days->count(),
                '7_days' => $users7Days->count(),
                'expired' => $expiredUsers->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error checking license expiry', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    protected function notifyAboutExpiringLicenses($users, int $days): void
    {
        foreach ($users as $user) {
            $user->notify(new LicenseExpiryReminder($user, $days));
        }
    }

    protected function notifyAboutExpiredLicenses($users): void
    {
        foreach ($users as $user) {
            $user->notify(new LicenseExpiryReminder($user, 0));
        }
    }
}

