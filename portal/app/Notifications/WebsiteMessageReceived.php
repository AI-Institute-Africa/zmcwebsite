<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WebsiteMessageReceived extends Notification
{
    use Queueable;

    public function __construct(public Complaint $message) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->isFoiRequest() ? 'New FOI request for access to information' : 'New website message',
            'message' => $this->message->subject ?: 'Website enquiry',
            'sender' => $this->message->full_name,
            'reference' => $this->reference(),
            'url' => route('staff.pr.messages.show', $this->message),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->isFoiRequest()) {
            return (new MailMessage)
                ->subject('New FOI request for access to information: ' . $this->reference())
                ->greeting('New request for access to information')
                ->line('A request for access to information held by ZMC has been submitted on the website (First Schedule, S.I. 229 of 2021).')
                ->line('A decision is due by ' . ($this->message->response_due_at?->format('j F Y') ?? 'the 21-working-day deadline') . '.')
                ->line('From: ' . $this->message->full_name)
                ->line('Email: ' . $this->message->email)
                ->line('Reference: ' . $this->reference())
                ->line($this->message->message)
                ->action('Open FOI request', route('staff.pr.messages.show', $this->message));
        }

        return (new MailMessage)
            ->subject('New contact form message: ' . $this->reference())
            ->greeting('New website contact message')
            ->line('A new enquiry has been submitted on the ZMC website.')
            ->line('From: ' . $this->message->full_name)
            ->line('Email: ' . $this->message->email)
            ->line('Subject: ' . ($this->message->subject ?: 'Website enquiry'))
            ->line('Reference: ' . $this->reference())
            ->line($this->message->message)
            ->action('Open Contact Messages', route('staff.pr.messages.show', $this->message));
    }

    private function isFoiRequest(): bool
    {
        return $this->message->type === 'foi_request';
    }

    private function reference(): string
    {
        return $this->message->reference_number ?: ('ENQ-' . str_pad($this->message->id, 6, '0', STR_PAD_LEFT));
    }
}
