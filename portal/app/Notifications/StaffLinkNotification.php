<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Consent flow for organisation <-> practitioner links.
 * type: 'request' (to practitioner), 'accepted' | 'declined' (to organisation).
 */
class StaffLinkNotification extends Notification
{
    public function __construct(public string $type, public string $organisation, public string $practitioner, public string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function message(): string
    {
        return match ($this->type) {
            'request' => "{$this->organisation} wants to link you as a member of staff. If you accept, they can view your Digital ID and pay your accreditation renewals. You can decline.",
            'accepted' => "{$this->practitioner} accepted your staff link request.",
            default => "{$this->practitioner} declined your staff link request.",
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->type === 'request' ? 'Organisation link request' : 'Staff link ' . $this->type,
            'message' => $this->message(),
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->type === 'request' ? 'Link request from ' . $this->organisation : 'Staff link ' . $this->type)
            ->greeting('Hello ' . ($notifiable->name ?: '') . ',')
            ->line($this->message())
            ->action('Open portal', $this->url)
            ->line('Zimbabwe Media Commission');
    }
}
