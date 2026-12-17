<?php

namespace App\Support;

use App\Models\Complaint;
use Illuminate\Support\Facades\Mail;

/**
 * FOIA appeal emails to the appellant.
 *
 * The acknowledgement is sent AFTER payment is received (the appeal is only
 * processed once paid), signed by the Appeals Desk.
 */
class AppealMailer
{
    private const CONTACT = "Hotline: 0719 299 150\n+263 242 253509/10\ninfo@zmc.org.zw";

    public static function acknowledgement(Complaint $appeal, string $paymentLine = 'Payment received.'): void
    {
        self::send(
            $appeal,
            'ZMC FOIA appeal received',
            "Dear {$appeal->full_name},\n\n"
            . "Your appeal has been received and registered by the Zimbabwe Media Commission (ZMC).\n"
            . "{$paymentLine}\n"
            . "Please keep this email for follow-up. An officer will contact you in due course regarding your appeal.\n\n"
            . "For enquiries, contact us:\n" . self::CONTACT . "\n\n"
            . "Regards,\nAppeals Desk\nZimbabwe Media Commission"
        );
    }

    public static function paymentRejected(Complaint $appeal, string $reason): void
    {
        self::send(
            $appeal,
            'ZMC FOIA appeal payment not verified — ' . $appeal->reference_number,
            "Dear {$appeal->full_name},\n\n"
            . "We could not verify the payment for your FOIA appeal ({$appeal->reference_number}).\n"
            . "Reason: {$reason}\n\n"
            . "Please correct the payment details or upload a valid proof of payment, then submit again.\n\n"
            . "For enquiries, contact us:\n" . self::CONTACT . "\n\n"
            . "Regards,\nAppeals Desk\nZimbabwe Media Commission"
        );
    }

    private static function send(Complaint $appeal, string $subject, string $body): void
    {
        if (!filled($appeal->email ?? null)) {
            return;
        }

        try {
            Mail::raw($body, function ($message) use ($appeal, $subject) {
                $message->to($appeal->email)->subject($subject);
            });
        } catch (\Throwable $mailException) {
            // A mail failure must never undo a paid/registered appeal.
            report($mailException);
        }
    }
}
