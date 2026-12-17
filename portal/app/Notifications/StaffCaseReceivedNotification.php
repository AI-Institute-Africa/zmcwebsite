<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Notifications\Notification;

/**
 * Tells ZMC staff that a new complaint or appeal has arrived.
 * In-portal (database) only: staff are not emailed for internal notifications.
 */
class StaffCaseReceivedNotification extends Notification
{
    public function __construct(public Complaint $case)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isAppeal = $this->case->type === 'appeal';

        return [
            'title' => $isAppeal ? 'New FOIA appeal received' : 'New complaint received',
            'message' => ($this->case->subject ?: ($isAppeal ? 'FOIA appeal' : 'Media complaint'))
                . ' from ' . $this->case->full_name,
            'reference' => $this->case->reference(),
            'type' => $this->case->type,
            'url' => $isAppeal
                ? route('staff.appeals.show', $this->case)
                : route('staff.research.dashboard'),
        ];
    }
}
