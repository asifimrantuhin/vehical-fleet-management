<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseExpiryReminder extends Notification implements ShouldQueue
{
    use Queueable;

    protected $user;
    protected $daysUntilExpiry;

    public function __construct(User $user, int $daysUntilExpiry = 30)
    {
        $this->user = $user;
        $this->daysUntilExpiry = $daysUntilExpiry;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        $subject = $this->daysUntilExpiry === 0
            ? 'Driver License Expired: ' . $this->user->name
            : "Driver License Expiring in {$this->daysUntilExpiry} Days: " . $this->user->name;

        $message = $this->daysUntilExpiry === 0
            ? 'Your driver license has expired and requires immediate renewal.'
            : "Your driver license will expire in {$this->daysUntilExpiry} days.";

        return (new MailMessage)
            ->subject($subject)
            ->line($message)
            ->line('Driver: ' . $this->user->name)
            ->line('License Number: ' . ($this->user->license_number ?? 'N/A'))
            ->line('Expiry Date: ' . $this->user->license_expiry->format('M d, Y'))
            ->action('Update License', url('/users/' . $this->user->id))
            ->line('Thank you for using our fleet management system!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'license_expiry_reminder',
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            'license_number' => $this->user->license_number,
            'expiry_date' => $this->user->license_expiry->format('Y-m-d'),
            'days_until_expiry' => $this->daysUntilExpiry,
            'is_expired' => $this->daysUntilExpiry === 0,
            'message' => $this->daysUntilExpiry === 0
                ? "Driver license for {$this->user->name} has expired"
                : "Driver license for {$this->user->name} will expire in {$this->daysUntilExpiry} days",
        ];
    }
}

