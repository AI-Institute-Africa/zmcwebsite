<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a practitioner their complaint's status changed (shown in-portal and emailed). */
class ComplaintStatusNotification extends Notification
{
    public function __construct(public Complaint $complaint)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function label(): string
    {
        return ucfirst(str_replace('_', ' ', (string) $this->complaint->status));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Complaint update',
            'message' => "Your complaint {$this->complaint->reference_number} is now: {$this->label()}.",
            'url' => \App\Support\WebsiteContent::websiteUrl('complaints'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Update on your complaint ' . $this->complaint->reference_number)
            ->greeting('Hello ' . ($notifiable->name ?: '') . ',')
            ->line("The status of your complaint {$this->complaint->reference_number} is now: {$this->label()}.")
            ->action('View my complaints', \App\Support\WebsiteContent::websiteUrl('complaints'))
            ->line('Zimbabwe Media Commission');
    }
}
