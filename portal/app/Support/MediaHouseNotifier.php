<?php

namespace App\Support;

use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;

/**
 * Applicant emails for media house registration:
 * - a payment confirmation as soon as the registration fee is confirmed;
 * - the registration certificate soft copy once Production generates it.
 *
 * They go to the contact person named on the application, falling back to the
 * account email. Marker columns keep each email to a single send.
 */
class MediaHouseNotifier
{
    /** Public website verification URL for a mass media service's registration number. */
    public static function verificationUrl(?string $registrationNumber): string
    {
        $baseUrl = rtrim((string) config('app.website_url', 'https://zmc.org.zw'), '/');
        $number = trim((string) $registrationNumber);

        return $baseUrl . '/verify-media-house' . ($number !== '' ? '?number=' . rawurlencode($number) : '');
    }

    /** Flattened application form data (AP1 fields may be nested). */
    public static function formData(Application $application): array
    {
        $form = $application->form_data;
        if (is_string($form)) {
            $form = json_decode($form, true);
        }
        $form = is_array($form) ? $form : [];

        return isset($form['ap1']) && is_array($form['ap1']) ? array_merge($form, $form['ap1']) : $form;
    }

    public static function contactEmail(Application $application): ?string
    {
        $application->loadMissing('applicant', 'registrationRecord');
        $form = self::formData($application);

        $candidates = [
            $form['contact_person_email'] ?? null,
            $form['contact_email'] ?? null,
            $application->registrationRecord?->contact_person_email,
            $application->applicant?->email,
        ];

        foreach ($candidates as $email) {
            if (is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                return trim($email);
            }
        }

        return null;
    }

    public static function contactName(Application $application): string
    {
        $application->loadMissing('applicant', 'registrationRecord');
        $form = self::formData($application);

        foreach ([
            $form['contact_person_name'] ?? null,
            $form['contact_person'] ?? null,
            $application->registrationRecord?->contact_person_name,
            $application->applicant?->name,
        ] as $name) {
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }

        return 'Applicant';
    }

    /** Confirmation of the registration fee payment. */
    public static function sendPaymentConfirmation(Application $application): bool
    {
        if ($application->application_type !== 'registration' || $application->payment_confirmation_email_sent_at) {
            return false;
        }

        $email = self::contactEmail($application);
        if (!$email) {
            return false;
        }

        try {
            Mail::send('emails.media_house_payment_confirmed', [
                'application' => $application,
                'contactName' => self::contactName($application),
            ], function ($message) use ($email, $application) {
                $message->to($email)->subject('ZMC registration payment confirmed - ' . $application->reference);
            });

            $application->forceFill(['payment_confirmation_email_sent_at' => now()])->saveQuietly();

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /** The payload the official certificate view expects. */
    public static function certificatePayload(Application $application, ?array $overrides = null): array
    {
        $application->loadMissing('applicant', 'registrationRecord');
        $record = $application->registrationRecord;
        $form = self::formData($application);

        $orgName = '—';
        foreach ([
            $form['ap1_org_name'] ?? null,
            $form['org_name'] ?? null,
            $form['organization_name'] ?? null,
            $form['media_house_name'] ?? null,
            $form['entity_name'] ?? null,
            $form['trading_name'] ?? null,
            $application->applicant?->name,
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $orgName = trim((string) $candidate);
                break;
            }
        }

        $category = $form['ap1_category'] ?? $form['category'] ?? $form['mass_media_category']
            ?? $application->media_house_category_code ?? 'Mass Media Service';
        $regNo = $record?->registration_no ?? $application->receipt_number ?? $application->generateFormattedNumber();
        $qrValue = self::verificationUrl($record?->registration_no);

        $payload = array_merge([
            'org_name'          => $orgName,
            'category'          => $category,
            'reg_no'            => $regNo,
            'issue_date'        => optional($record?->issued_at)->format('Y-m-d') ?: now()->format('Y-m-d'),
            'valid_until'       => optional($record?->expires_at)->format('Y-m-d') ?: now()->addYears(5)->format('Y-m-d'),
            'right_sign_title'  => \App\Support\MasterSettings::get('card.signatory_title', 'EXECUTIVE SECRETARY'),
            'certificate_title' => 'CERTIFICATE',
            'certificate_sub'   => 'Of Registration For A Mass Media Service',
            'qr_value'          => $qrValue,
        ], $overrides ?? (array) ($form['certificate_edits'] ?? []));

        // The media-house certificate uses the Commission's Executive Secretary
        // title consistently; ignore legacy CEO values from old saved payloads.
        $payload['right_sign_title'] = 'EXECUTIVE SECRETARY';

        foreach (['issue_date', 'valid_until'] as $key) {
            try {
                $payload[$key] = \Illuminate\Support\Carbon::parse($payload[$key])->format('d/m/Y');
            } catch (\Throwable $exception) {
                // leave the raw value
            }
        }

        $payload['qr_image'] = extension_loaded('gd') && !empty($payload['qr_value'])
            ? PractitionerCard::qrDataUri((string) $payload['qr_value'])
            : null;

        return $payload;
    }

    /** Email the generated registration certificate as a PDF soft copy. */
    public static function sendCertificateSoftCopy(Application $application): bool
    {
        if ($application->application_type !== 'registration' || $application->certificate_email_sent_at) {
            return false;
        }

        $email = self::contactEmail($application);
        if (!$email) {
            return false;
        }

        try {
            $payload = self::certificatePayload($application);
            $pdf = Pdf::loadView('staff.production.registration_certificate_pdf', [
                'application' => $application,
                'record' => $application->registrationRecord,
                'payload' => $payload,
                'logo' => extension_loaded('gd') ? self::logoDataUri() : null,
                'generatedAt' => now(),
            ])->setPaper('a4', 'portrait')->setOptions(['isFontSubsettingEnabled' => true]);

            $output = $pdf->output();
            $reference = trim((string) preg_replace('/[^A-Za-z0-9\-_]+/', '-', (string) $application->reference), '-');

            Mail::send('emails.media_house_certificate', [
                'application' => $application,
                'contactName' => self::contactName($application),
                'registrationNumber' => $payload['reg_no'] ?? null,
            ], function ($message) use ($email, $application, $output, $reference) {
                $message->to($email)->subject('ZMC registration certificate - ' . $application->reference);
                $message->attachData($output, 'ZMC-Registration-Certificate-' . ($reference ?: $application->id) . '.pdf', ['mime' => 'application/pdf']);
            });

            $application->forceFill(['certificate_email_sent_at' => now()])->saveQuietly();

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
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
