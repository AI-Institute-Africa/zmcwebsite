<?php

namespace App\Services;

use App\Models\AccreditationRecord;
use App\Models\Application;
use Illuminate\Support\Str;

/**
 * Builds a pre-filled AP5 renewal draft from an accreditation record.
 * Used by the expiry automation and by organisations renewing on behalf of staff.
 */
class RenewalDraftService
{
    /**
     * An existing renewal for this record created recently (drafts included),
     * so we never create duplicates.
     */
    public function existingRenewal(AccreditationRecord $record): ?Application
    {
        return Application::where('application_type', 'accreditation')
            ->where('request_type', 'renewal')
            ->where('applicant_user_id', $record->holder_user_id)
            ->where('form_data->accreditation_number', $record->accreditation_number)
            ->where('created_at', '>=', now()->subDays(120))
            ->latest('id')
            ->first();
    }

    /** Foreign nationals pay the foreign renewal fee. */
    public function scopeFor(AccreditationRecord $record): string
    {
        $n = strtolower(trim((string) $record->nationality));

        return ($n !== '' && !str_contains($n, 'zimbabw')) ? 'foreign' : 'local';
    }

    /** Create the draft unless one exists. Returns the draft (new or existing), or null if the record has no holder. */
    public function ensureDraft(AccreditationRecord $record, bool $auto = true): ?Application
    {
        if (!$record->holder_user_id) {
            return null;
        }

        if ($existing = $this->existingRenewal($record)) {
            return $existing;
        }

        $sex = strtolower((string) $record->sex);

        $formData = array_filter([
            'request_type' => 'renewal',
            'practitioner_type' => $record->organisation ? 'employed' : 'freelancer',
            'surname' => $record->surname,
            'first_name' => $record->first_name,
            'other_names' => $record->other_names,
            'gender' => in_array($sex, ['male', 'female'], true) ? $sex : null,
            'dob' => optional($record->date_of_birth)->format('Y-m-d'),
            'nationality' => $record->nationality,
            'national_id' => $record->id_number,
            'accreditation_number' => $record->accreditation_number,
            'current_step' => 1,
            'auto_renewal_draft' => $auto ? true : null,
        ], fn ($v) => $v !== null && $v !== '');

        return Application::create([
            'reference' => 'DRAFT-AP5-' . now()->format('Y') . '-' . Str::upper(Str::random(6)),
            'applicant_user_id' => $record->holder_user_id,
            'application_type' => 'accreditation',
            'request_type' => 'renewal',
            'journalist_scope' => $this->scopeFor($record),
            'collection_region' => 'harare',
            'form_data' => $formData,
            'is_draft' => true,
            'status' => Application::DRAFT,
        ]);
    }
}
