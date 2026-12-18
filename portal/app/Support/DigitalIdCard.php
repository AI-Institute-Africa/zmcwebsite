<?php

namespace App\Support;

use App\Models\AccreditationRecord;
use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/**
 * Renders a practitioner's Digital ID (front and back) as a PDF so it can be
 * attached to collection emails.
 */
class DigitalIdCard
{
    public static function recordForApplication(Application $application): ?AccreditationRecord
    {
        $record = AccreditationRecord::where('application_id', $application->id)->latest('id')->first();
        if ($record) {
            return $record;
        }

        return $application->applicant_user_id
            ? AccreditationRecord::where('holder_user_id', $application->applicant_user_id)->latest('id')->first()
            : null;
    }

    public static function pdf(AccreditationRecord $record): ?DomPdf
    {
        // The QR code and embedded images need GD. Without it the PDF still
        // renders with all the text details.
        $withImages = extension_loaded('gd');
        $card = PractitionerCard::viewData($record, $withImages);
        if (!$withImages) {
            $card['photoUrl'] = null;
        }

        return Pdf::loadView('portal.accreditation.digital_id_pdf', [
            'card' => $card,
            'record' => $record,
            'logo' => $withImages ? self::logoDataUri() : null,
            'generatedAt' => now(),
        ])->setPaper('a4')->setOptions(['isFontSubsettingEnabled' => true]);
    }

    /**
     * Render the card once so the caller can both decide whether to mention the
     * attachment and attach it.
     *
     * @return array{data:string,name:string}|null
     */
    public static function attachment(?AccreditationRecord $record): ?array
    {
        if (!$record) {
            return null;
        }

        try {
            $pdf = self::pdf($record);

            return $pdf ? ['data' => $pdf->output(), 'name' => self::filename($record)] : null;
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }

    public static function attachTo($message, ?AccreditationRecord $record): bool
    {
        $attachment = self::attachment($record);
        if (!$attachment) {
            return false;
        }

        $message->attachData($attachment['data'], $attachment['name'], ['mime' => 'application/pdf']);

        return true;
    }

    private static function filename(AccreditationRecord $record): string
    {
        $number = (string) ($record->accreditation_number ?: $record->certificate_no ?: $record->record_number ?: $record->id);
        $safe = trim((string) preg_replace('/[^A-Za-z0-9\-_.]+/', '-', $number), '-');

        return 'ZMC-Digital-ID-' . ($safe !== '' ? $safe : $record->id) . '.pdf';
    }

    private static function logoDataUri(): ?string
    {
        $path = public_path('zmc_logo.png');
        if (!is_file($path)) {
            $path = public_path('images/zmc_logo.png');
        }

        return is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
    }
}
