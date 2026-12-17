<?php

namespace App\Support;

use App\Models\Complaint;
use App\Models\User;
use App\Notifications\StaffCaseReceivedNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Case notifications.
 *
 * Staff/ZMC side: in-portal database notifications only (no email).
 * Public submitter: email.
 */
class CaseNotifier
{
    public static function staffRolesFor(Complaint $case): array
    {
        return $case->type === 'appeal'
            ? ['public_info_compliance']
            : ['complaints_officer', 'research_training'];
    }

    /** In-portal notification for the officers who handle this kind of case. */
    public static function notifyStaffReceived(Complaint $case): void
    {
        try {
            $recipients = User::role(self::staffRolesFor($case))->get();
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new StaffCaseReceivedNotification($case));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** Email the submitter that their case has been reviewed. */
    public static function emailReviewed(Complaint $case): void
    {
        if (!$case->email) {
            return;
        }

        $label = $case->type === 'appeal' ? 'appeal' : 'complaint';
        $reference = $case->reference();

        $body = "Dear {$case->full_name},\n\n"
            . "Your {$label} ({$reference}) has been reviewed by the Zimbabwe Media Commission.\n"
            . "It is now being handled by our team. We will contact you as soon as a response is ready.\n\n"
            . "Please quote your reference number in any follow-up.\n"
            . CaseSignature::textBlock(null);

        try {
            Mail::raw($body, fn ($mail) => $mail
                ->to($case->email)
                ->subject("ZMC {$label} under review - {$reference}"));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
