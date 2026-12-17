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
    public static function acknowledgement(Complaint $appeal, string $paymentLine = 'Payment received.'): void
    {
        $telephone = (string) config('organization.foia_phone', '+263 (4) 700 991-5');
        $contactEmail = 'info@zmc.org.zw';

        self::send(
            $appeal,
            'ZMC FOIA appeal received — ' . $appeal->reference_number,
            "Dear {$appeal->full_name},\n\n"
            . "Your appeal has been received and registered by the Zimbabwe Media Commission (ZMC).\n"
            . "Reference number: {$appeal->reference_number}\n"
            . "{$paymentLine}\n"
            . "Please keep this number for follow-up. An officer will contact you in due course regarding your appeal.\n\n"
            . "For enquiries, call {$telephone} or email {$contactEmail}, quoting your reference number.\n\n"
            . "Regards,\nAppeals Desk\nZimbabwe Media Commission"
        );
    }

    public static function paymentRejected(Complaint $appeal, string $reason): void
    {
        $telephone = (string) config('organization.foia_phone', '+263 (4) 700 991-5');
        $contactEmail = 'info@zmc.org.zw';

        self::send(
            $appeal,
            'ZMC FOIA appeal payment not verified — ' . $appeal->reference_number,
            "Dear {$appeal->full_name},\n\n"
            . "We could not verify the payment for your FOIA appeal ({$appeal->reference_number}).\n"
            . "Reason: {$reason}\n\n"
            . "Please correct the payment details or upload a valid proof of payment, then submit again.\n\n"
            . "For enquiries, call {$telephone} or email {$contactEmail}, quoting your reference number.\n\n"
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
