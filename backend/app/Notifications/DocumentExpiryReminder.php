<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentExpiryReminder extends Notification implements ShouldQueue
{
    use Queueable;

    protected $document;
    protected $daysUntilExpiry;

    public function __construct(Document $document, int $daysUntilExpiry = 30)
    {
        $this->document = $document;
        $this->daysUntilExpiry = $daysUntilExpiry;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        $subject = $this->daysUntilExpiry === 0
            ? 'Document Expired: ' . $this->document->title
            : "Document Expiring in {$this->daysUntilExpiry} Days: " . $this->document->title;

        $message = $this->daysUntilExpiry === 0
            ? 'This document has expired and requires immediate attention.'
            : "This document will expire in {$this->daysUntilExpiry} days.";

        return (new MailMessage)
            ->subject($subject)
            ->line($message)
            ->line('Document: ' . $this->document->title)
            ->line('Category: ' . ucfirst($this->document->category))
            ->line('Expiry Date: ' . $this->document->expiry_date->format('M d, Y'))
            ->when($this->document->vehicle, function ($mail) {
                return $mail->line('Vehicle: ' . $this->document->vehicle->registration_number);
            })
            ->action('View Document', url('/documents/' . $this->document->id))
            ->line('Thank you for using our fleet management system!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'document_expiry_reminder',
            'document_id' => $this->document->id,
            'document_title' => $this->document->title,
            'category' => $this->document->category,
            'expiry_date' => $this->document->expiry_date->format('Y-m-d'),
            'days_until_expiry' => $this->daysUntilExpiry,
            'is_expired' => $this->daysUntilExpiry === 0,
            'message' => $this->daysUntilExpiry === 0
                ? "Document '{$this->document->title}' has expired"
                : "Document '{$this->document->title}' will expire in {$this->daysUntilExpiry} days",
        ];
    }
}

