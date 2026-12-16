<?php

namespace App\Support;

/**
 * The fields / documents of the accreditation (AP3) form that ZMC staff can flag when they
 * return an application for correction. Keys are the form input names in
 * resources/views/portal/accreditation/new.blade.php.
 */
class CorrectionFields
{
    /** @return array<string, array<string,string>> group => [field name => label] */
    public static function groups(): array
    {
        return [
            'Personal details' => [
                'title' => 'Title',
                'surname' => 'Surname',
                'first_name' => 'First name',
                'other_names' => 'Other names',
                'dob' => 'Date of birth',
                'birth_place' => 'Place and country of birth',
                'marital_status' => 'Marital status',
                'gender' => 'Sex',
                'nationality' => 'Nationality',
                'national_reg_no' => 'National registration number',
                'passport_no' => 'Passport number',
                'passport_expiry' => 'Passport expiry date',
            ],
            'Contact details' => [
                'address' => 'Residential address',
                'province' => 'Province',
                'phone' => 'Phone number',
                'cell' => 'Cell number',
                'email' => 'Email address',
            ],
            'Employment / medium' => [
                'employment_type' => 'Employment type',
                'media_org' => 'Media organisation',
                'designation' => 'Designation',
                'medium_type' => 'Medium type',
                'media_org_address' => 'Organisation address',
                'media_org_email' => 'Organisation email',
                'immediate_supervisor' => 'Immediate supervisor',
                'editor_publisher_name' => 'Editor / publisher details',
            ],
            'Foreign journalists' => [
                'port_of_entry' => 'Port of entry',
                'proposed_arrival_date' => 'Proposed arrival date',
                'special_assignment' => 'Special assignment',
            ],
            'Documents' => [
                'passport_photo' => 'Passport photo',
                'id_scan' => 'ID / passport scan',
                'passport_biodata_page' => 'Passport bio-data page',
                'employment_letter' => 'Employment letter',
                'reference_letter' => 'Reference letter',
                'educational_certificate' => 'Educational certificate',
                'clearance_letter' => 'Clearance letter',
            ],
        ];
    }

    /** @return array<string,string> field name => label */
    public static function labels(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    /** Keep only known field names (input comes from a staff form). */
    public static function sanitize($input): array
    {
        $allowed = array_keys(self::labels());

        return array_values(array_intersect($allowed, array_map('strval', (array) $input)));
    }
}
