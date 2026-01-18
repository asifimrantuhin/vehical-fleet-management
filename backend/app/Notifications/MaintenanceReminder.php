<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceReminder extends Notification implements ShouldQueue
{
    use Queueable;

    protected $maintenance;

    public function __construct(Maintenance $maintenance)
    {
        $this->maintenance = $maintenance;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Maintenance Reminder: ' . $this->maintenance->maintenance_number)
            ->line('A maintenance is scheduled for ' . $this->maintenance->scheduled_date->format('M d, Y'))
            ->line('Vehicle: ' . $this->maintenance->vehicle->registration_number)
            ->line('Type: ' . ucfirst($this->maintenance->type))
            ->line('Service: ' . ucfirst(str_replace('_', ' ', $this->maintenance->service_type ?? 'N/A')))
            ->action('View Maintenance', url('/maintenance/' . $this->maintenance->id))
            ->line('Thank you for using our fleet management system!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'maintenance_reminder',
            'maintenance_id' => $this->maintenance->id,
            'maintenance_number' => $this->maintenance->maintenance_number,
            'scheduled_date' => $this->maintenance->scheduled_date->format('Y-m-d'),
            'vehicle' => $this->maintenance->vehicle->registration_number,
            'message' => 'Maintenance scheduled for ' . $this->maintenance->scheduled_date->format('M d, Y'),
        ];
    }
}

