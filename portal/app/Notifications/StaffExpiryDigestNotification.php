<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One digest per media house listing linked staff whose accreditation is expiring or lapsed. */
class StaffExpiryDigestNotification extends Notification
{
    /** @param array<int, array{name:string, number:string, expires_on:?string, days:int}> $items */
    public function __construct(public array $items)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function lines(): array
    {
        return array_map(function ($i) {
            $when = $i['days'] < 0 ? 'expired ' . abs($i['days']) . ' day(s) ago'
                : ($i['days'] === 0 ? 'expires today' : 'expires in ' . $i['days'] . ' day(s)');

            return "{$i['name']} ({$i['number']}) {$when}";
        }, $this->items);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Staff accreditations need renewal',
            'message' => implode('; ', $this->lines()),
            'url' => route('mediahouse.staff.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Staff accreditations expiring: ' . count($this->items))
            ->greeting('Hello ' . ($notifiable->name ?: '') . ',')
            ->line('The following linked staff accreditations need attention:');

        foreach ($this->lines() as $line) {
            $mail->line('- ' . $line);
        }

        return $mail
            ->action('Manage staff and renewals', route('mediahouse.staff.index'))
            ->line('Zimbabwe Media Commission');
    }
}
