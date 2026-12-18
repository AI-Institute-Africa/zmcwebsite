<?php

namespace App\Support;

use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\ApplicationDocument;
use Carbon\Carbon;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Storage;

/**
 * Everything a practitioner's Digital ID / media card needs, in one place.
 *
 * - recordAttributes(): the columns an AccreditationRecord should carry, taken from the
 *   submitted application (used when the record is created and by the backfill command).
 * - viewData(): what the Digital ID page and dashboard preview render.
 */
class PractitionerCard
{
    /** Columns for an AccreditationRecord, derived from the application's form data. */
    public static function recordAttributes(Application $application): array
    {
        $fd = is_array($application->form_data) ? $application->form_data : (json_decode((string) $application->form_data, true) ?: []);
        $scope = strtolower((string) ($application->journalist_scope ?? ($fd['journalist_scope'] ?? 'local')));
        $dob = null;
        try {
            $dob = !empty($fd['dob']) ? Carbon::parse($fd['dob'])->toDateString() : null;
        } catch (\Throwable $e) {
            $dob = null;
        }

        $phone = trim(($fd['phone_country_code'] ?? '') . ' ' . ($fd['phone'] ?? ''));
        $attrs = [
            'first_name' => self::clean($fd['first_name'] ?? null),
            'surname' => self::clean($fd['surname'] ?? ($fd['last_name'] ?? null)),
            'other_names' => self::clean($fd['other_names'] ?? null),
            'organisation' => self::clean($fd['media_org'] ?? ($fd['employer'] ?? ($fd['organisation_name'] ?? null))),
            'category' => $scope === 'foreign' ? 'Foreign' : 'Local',
            'id_number' => self::clean($fd['national_reg_no'] ?? ($fd['national_id'] ?? ($fd['id_number'] ?? null))),
            'passport_number' => self::clean($fd['passport_no'] ?? ($fd['passport_number'] ?? null)),
            'marital_status' => self::clean($fd['marital_status'] ?? null),
            'sex' => self::clean($fd['gender'] ?? null),
            'date_of_birth' => $dob,
            'birth_place' => self::clean($fd['birth_place'] ?? null),
            'nationality' => self::clean($fd['nationality'] ?? null),
            'physical_address' => self::clean($fd['address'] ?? null),
            'province' => self::clean($fd['province'] ?? null),
            'phone' => self::clean($phone),
            'cell' => self::clean($fd['cell'] ?? null),
            'email' => self::clean($fd['email'] ?? null),
            'medium' => self::clean($fd['medium_type'] ?? null),
            'designation' => self::clean(($fd['designation'] ?? null) === 'other' ? ($fd['designation_other'] ?? null) : ($fd['designation'] ?? null)),
        ];

        $photo = self::photoDocument($application);
        if ($photo && $photo->file_path) {
            $attrs['photo_path'] = $photo->file_path;
        }

        return array_filter($attrs, fn ($v) => $v !== null && $v !== '');
    }

    /** The applicant's current passport photo document, if any. */
    public static function photoDocument(Application $application): ?ApplicationDocument
    {
        return ApplicationDocument::where('application_id', $application->id)
            ->where('doc_type', 'passport_photo')
            ->where(fn ($q) => $q->where('is_current', true)->orWhereNull('is_current'))
            ->latest('id')
            ->first();
    }

    /** The card photo as an embeddable data URI (the files live in private storage). */
    public static function photoDataUri(AccreditationRecord $record): ?string
    {
        $candidates = [];
        $doc = $record->application ? self::photoDocument($record->application) : null;
        if ($doc && $doc->file_path) {
            $candidates[] = $doc->file_path;
        }
        if ($record->photo_path) {
            $candidates[] = $record->photo_path;
        }

        foreach (array_unique($candidates) as $path) {
            foreach (['public', 'local'] as $diskName) {
                try {
                    $disk = Storage::disk($diskName);
                    if (!$disk->exists($path) || $disk->size($path) > 8 * 1024 * 1024) {
                        continue;
                    }
                    $mime = $disk->mimeType($path) ?: 'image/jpeg';
                    if (str_starts_with($mime, 'image/')) {
                        return 'data:' . $mime . ';base64,' . base64_encode($disk->get($path));
                    }
                } catch (\Throwable $e) {
                    // try the next disk
                }
            }
        }

        // Last resort: bytes backed up in the database.
        if ($doc && $doc->id) {
            try {
                $bytes = \DB::table($doc->getTable())->where('id', $doc->id)->value('file_data');
                if (is_resource($bytes)) {
                    $bytes = stream_get_contents($bytes);
                }
                if (is_string($bytes) && $bytes !== '' && strlen($bytes) <= 8 * 1024 * 1024) {
                    $mime = $doc->mime && str_starts_with($doc->mime, 'image/') ? $doc->mime : 'image/jpeg';

                    return 'data:' . $mime . ';base64,' . base64_encode($bytes);
                }
            } catch (\Throwable $e) {
                // no photo
            }
        }

        return null;
    }

    public static function verifyUrl(AccreditationRecord $record): string
    {
        $number = self::accreditationNumber($record->application, $record);

        return WebsiteContent::websiteUrl('verify-accreditation') . '?number=' . rawurlencode((string) $number);
    }

    public static function qrDataUri(string $data, int $size = 260): string
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            try {
                $svg = (new SvgWriter())->write(new QrCode(
                    data: $data,
                    errorCorrectionLevel: ErrorCorrectionLevel::High,
                    size: $size,
                    margin: 4,
                ))->getString();

                return 'data:image/svg+xml;base64,' . base64_encode($svg);
            } catch (\Throwable $e) {
                return '';
            }
        }

        try {
            $png = (new PngWriter())->write(new QrCode(
                data: $data,
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: $size,
                margin: 4,
            ))->getString();

            return 'data:image/png;base64,' . base64_encode($png);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Short tamper-evident code printed on the card (an HMAC of the card's key facts). */
    public static function securityCode(AccreditationRecord $record): string
    {
        $number = self::accreditationNumber($record->application, $record);
        $raw = hash_hmac('sha256', $number . '|' . optional($record->expires_at)->format('Y-m-d') . '|' . $record->id, (string) config('app.key'));

        return strtoupper(implode('-', str_split(substr($raw, 0, 12), 4)));
    }

    /**
     * The holder's ID exactly as it should appear everywhere (Digital ID, officer
     * preview, card preview): the record's value, falling back to the submitted
     * application. Foreign practitioners show their passport first.
     */
    public static function idNumber(AccreditationRecord $record): string
    {
        $record->loadMissing('application');

        return self::idNumberForApplication($record->application, $record);
    }

    /**
     * The official accreditation number shown on the record, Digital ID,
     * officer preview, card preview, QR verification, and print output.
     */
    public static function accreditationNumber(?Application $application, ?AccreditationRecord $record = null): string
    {
        $record = $record ?: $application?->accreditationRecord;

        $candidates = [
            $record?->accreditation_number,
            $record?->certificate_no,
            $record?->record_number,
            $application?->accreditation_number,
            $application?->card_number,
            $application?->certificate_number,
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return strtoupper(trim((string) $candidate));
            }
        }

        if ($application) {
            try {
                $generated = trim((string) $application->generateFormattedNumber());
                if ($generated !== '') return strtoupper($generated);
            } catch (\Throwable $e) {
            }
        }

        return '—';
    }

    public static function idNumberForApplication(?Application $application, ?AccreditationRecord $record = null): string
    {
        $form = $application?->form_data;
        if (is_string($form)) {
            $form = json_decode($form, true);
        }
        $form = is_array($form) ? $form : [];
        if (isset($form['ap1']) && is_array($form['ap1'])) {
            $form = array_merge($form, $form['ap1']);
        }

        $scope = strtoupper((string) ($application?->journalist_scope ?? $form['journalist_scope'] ?? ''));
        $isForeign = str_contains($scope, 'FOREIGN')
            || str_contains(strtolower((string) ($record?->category ?? '')), 'foreign');

        $candidates = $isForeign
            ? [$record?->passport_number, $record?->id_number,
               $form['passport_no'] ?? null, $form['passport_number'] ?? null,
               $form['national_reg_no'] ?? null, $form['national_id'] ?? null, $form['id_number'] ?? null]
            : [$record?->id_number, $record?->passport_number,
               $form['national_reg_no'] ?? null, $form['national_id'] ?? null, $form['id_number'] ?? null,
               $form['passport_no'] ?? null, $form['passport_number'] ?? null];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return strtoupper(trim((string) $candidate));
            }
        }

        return '—';
    }

    /** @return array<string,mixed> */
    public static function viewData(AccreditationRecord $record, bool $withQr = true): array
    {
        $record->loadMissing('application', 'holder');
        $app = $record->application;
        $fallback = $app ? self::recordAttributes($app) : [];
        $get = fn (string $k) => $record->{$k} ?: ($fallback[$k] ?? null);

        $name = trim(implode(' ', array_filter([$get('first_name'), $get('other_names'), $get('surname')]))) ?: ($record->holder?->name ?? '—');
        $number = self::accreditationNumber($app, $record);
        $expired = $record->expires_at && $record->expires_at->isPast();
        $categoryCode = $app?->accreditation_category_code
            ?: $app?->media_house_category_code
            ?: ($app && is_array($app->form_data) ? ($app->form_data['category'] ?? null) : null)
            ?: $get('category');
        $photoEdits = is_array($app?->form_data) ? (array) ($app->form_data['card_edits'] ?? []) : [];

        return [
            'name' => $name,
            'initials' => strtoupper(mb_substr((string) ($get('first_name') ?: $name), 0, 1) . mb_substr((string) $get('surname'), 0, 1)),
            'number' => $number,
            'designation' => $get('designation') ?: 'Media Practitioner',
            'medium' => $get('medium'),
            'organisation' => $get('organisation'),
            'category' => $get('category'),
            'categoryCode' => $categoryCode,
            'idNumber' => self::idNumber($record),
            'issued' => optional($record->issued_at)->format('d M Y'),
            'expires' => optional($record->expires_at)->format('d M Y'),
            'expired' => $expired,
            'serial' => self::accreditationNumber($app, $record),
            'securityCode' => self::securityCode($record),
            'photoUrl' => self::photoDataUri($record),
            'photoPositionX' => max(0, min(100, (int) ($photoEdits['photo_position_x'] ?? 50))),
            'photoPositionY' => max(0, min(100, (int) ($photoEdits['photo_position_y'] ?? 50))),
            'photoZoom' => max(100, min(200, (int) ($photoEdits['photo_zoom'] ?? 100))),
            'verifyUrl' => self::verifyUrl($record),
            'qr' => $withQr ? self::qrDataUri(self::verifyUrl($record)) : null,
        ];
    }

    private static function clean($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
