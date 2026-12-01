<?php

namespace App\Notifications;

use App\Models\MediaHouseStaff;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when a media house reports that a practitioner has left, so ZMC
 * and the practitioner both know the employment link has ended.
 */
class StaffLeftOrganisationNotification extends Notification
{
    public function __construct(
        public MediaHouseStaff $link,
        public string $organisation,
        public string $practitioner,
        public string $audience // 'zmc' | 'practitioner'
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function message(): string
    {
        $date = optional($this->link->left_on)->format('d M Y') ?? 'an unspecified date';
        $reason = str_replace('_', ' ', (string) $this->link->left_reason);

        return $this->audience === 'zmc'
            ? "{$this->organisation} reports that {$this->practitioner} left the organisation on {$date} ({$reason}). Please review the practitioner's accreditation details."
            : "{$this->organisation} has recorded that your employment ended on {$date}. If this is wrong, contact the organisation or ZMC. You may need to update your accreditation details.";
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->audience === 'zmc' ? 'Practitioner left organisation' : 'Employment ended',
            'message' => $this->message(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->audience === 'zmc' ? 'Practitioner reported as left: ' . $this->practitioner : 'Your employment link was ended')
            ->greeting('Hello ' . ($notifiable->name ?: '') . ',')
            ->line($this->message())
            ->line('Zimbabwe Media Commission');
    }
}
