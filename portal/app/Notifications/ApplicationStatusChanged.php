<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Application $application, public string $message)
    {
    }

    public function via($notifiable): array
    {
        $channels = ['database'];

        // Returned applications also go out by email so the applicant is
        // notified of the reason without having to log in.
        if (
            in_array($this->application->status, Application::applicantHeldStatuses(), true)
            && filled($notifiable->email ?? null)
        ) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray($notifiable): array
    {
        return [
            'application_id' => $this->application->id,
            'reference' => $this->application->reference,
            'application_type' => $this->application->application_type,
            'request_type' => $this->application->request_type,
            'status' => $this->application->status,
            'message' => $this->message,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $status = Application::statusLabel($this->application->status);
        $reason = trim((string) $this->application->correction_notes) ?: 'See the portal for the full details.';
        $url = $this->application->application_type === 'registration'
            ? route('mediahouse.portal')
            : route('accreditation.portal');

        return (new MailMessage)
            ->from(
                config('mail.from.address') ?: 'no-reply@zmc.co.zw',
                config('mail.from.name') ?: 'Zimbabwe Media Commission'
            )
            ->subject("ZMC application {$this->application->reference} returned - {$status}")
            ->greeting('Hello ' . ($notifiable->name ?? 'Applicant') . ',')
            ->line("Your application {$this->application->reference} has been returned to you.")
            ->line("Status: {$status}")
            ->line("Reason: {$reason}")
            ->action('Open the portal', $url)
            ->line('Correct the highlighted items and resubmit.');
    }
}
