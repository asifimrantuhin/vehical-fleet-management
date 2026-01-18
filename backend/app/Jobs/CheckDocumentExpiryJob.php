<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\User;
use App\Notifications\DocumentExpiryReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckDocumentExpiryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        try {
            // Check documents expiring in 30 days
            $documents30Days = Document::where('expiry_date', '<=', now()->addDays(30))
                ->where('expiry_date', '>', now()->addDays(29))
                ->where('is_expired', false)
                ->get();

            // Check documents expiring in 15 days
            $documents15Days = Document::where('expiry_date', '<=', now()->addDays(15))
                ->where('expiry_date', '>', now()->addDays(14))
                ->where('is_expired', false)
                ->get();

            // Check documents expiring in 7 days
            $documents7Days = Document::where('expiry_date', '<=', now()->addDays(7))
                ->where('expiry_date', '>', now()->addDays(6))
                ->where('is_expired', false)
                ->get();

            // Check expired documents
            $expiredDocuments = Document::where('expiry_date', '<', now())
                ->where('is_expired', false)
                ->get();

            // Update expired documents
            foreach ($expiredDocuments as $document) {
                $document->update(['is_expired' => true]);
            }

            // Notify about expiring documents
            $this->notifyAboutExpiringDocuments($documents30Days, 30);
            $this->notifyAboutExpiringDocuments($documents15Days, 15);
            $this->notifyAboutExpiringDocuments($documents7Days, 7);
            $this->notifyAboutExpiredDocuments($expiredDocuments);

            Log::info('Document expiry check completed', [
                '30_days' => $documents30Days->count(),
                '15_days' => $documents15Days->count(),
                '7_days' => $documents7Days->count(),
                'expired' => $expiredDocuments->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error checking document expiry', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    protected function notifyAboutExpiringDocuments($documents, int $days): void
    {
        foreach ($documents as $document) {
            // Notify admins and fleet managers
            $users = User::whereIn('role', ['admin', 'fleet_manager'])
                ->where('is_active', true)
                ->get();

            foreach ($users as $user) {
                $user->notify(new DocumentExpiryReminder($document, $days));
            }

            // Notify vehicle owner if applicable
            if ($document->vehicle && $document->vehicle->vehicle_type === 'car') {
                // Add specific notifications for vehicle owners
            }
        }
    }

    protected function notifyAboutExpiredDocuments($documents): void
    {
        foreach ($documents as $document) {
            // Notify admins and fleet managers about expired documents
            $users = User::whereIn('role', ['admin', 'fleet_manager'])
                ->where('is_active', true)
                ->get();

            foreach ($users as $user) {
                $user->notify(new DocumentExpiryReminder($document, 0));
            }
        }
    }
}

