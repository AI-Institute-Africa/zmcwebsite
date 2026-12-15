<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The public Downloads page used to be a hard-coded list. Import those documents
 * so the PR officer can edit, hide or delete them like any other document.
 * Safe to run twice: rows that are already imported are skipped.
 */
return new class extends Migration {
    private function documents(): array
    {
        return [
            ['title' => 'Registration of a Mass Media Service - Form AP1', 'description' => 'For registering newspapers, radio, TV and online media houses', 'category' => 'registration_accreditation_forms', 'order' => 0, 'static_path' => '/documents/registration-mass-media-service-AP1.doc', 'name' => 'registration-mass-media-service-AP1.doc', 'mime' => 'application/msword', 'bytes' => 38912],
            ['title' => 'Registration of a News Agency - Form AP2', 'description' => 'For registering a news agency', 'category' => 'registration_accreditation_forms', 'order' => 1, 'static_path' => '/documents/registration-news-agency-AP2.doc', 'name' => 'registration-news-agency-AP2.doc', 'mime' => 'application/msword', 'bytes' => 37888],
            ['title' => 'Foreign Representative Office Permission - Form AP4', 'description' => 'For permission to operate a representative office of a foreign mass media service', 'category' => 'registration_accreditation_forms', 'order' => 2, 'static_path' => '/documents/registration-foreign-representative-office-AP4.doc', 'name' => 'registration-foreign-representative-office-AP4.doc', 'mime' => 'application/msword', 'bytes' => 35840],
            ['title' => 'Accreditation of a Journalist (Local) - Form AP3', 'description' => 'For accreditation of local journalists and media practitioners', 'category' => 'registration_accreditation_forms', 'order' => 3, 'static_path' => '/documents/accreditation-journalist-local-AP3.doc', 'name' => 'accreditation-journalist-local-AP3.doc', 'mime' => 'application/msword', 'bytes' => 64512],
            ['title' => 'Accreditation of a Journalist (Foreign) - Form AP3', 'description' => 'For accreditation of foreign and temporary journalists', 'category' => 'registration_accreditation_forms', 'order' => 4, 'static_path' => '/documents/accreditation-journalist-foreign-AP3.doc', 'name' => 'accreditation-journalist-foreign-AP3.doc', 'mime' => 'application/msword', 'bytes' => 49152],
            ['title' => 'Renewal of Registration / Accreditation - Form AP5', 'description' => 'For renewing existing registration, accreditation or permission', 'category' => 'registration_accreditation_forms', 'order' => 5, 'static_path' => '/documents/renewal-registration-accreditation-AP5.doc', 'name' => 'renewal-registration-accreditation-AP5.doc', 'mime' => 'application/msword', 'bytes' => 35840],
            ['title' => 'Mass Media Levy - Form AP6', 'description' => 'Levy return form for registered mass media owners', 'category' => 'registration_accreditation_forms', 'order' => 6, 'static_path' => '/documents/mass-media-levy-AP6.doc', 'name' => 'mass-media-levy-AP6.doc', 'mime' => 'application/msword', 'bytes' => 35840],
            ['title' => 'Freedom of Information Request Form', 'description' => 'Request for access to information (First Schedule, page 1479 of SI 229 of 2021)', 'category' => 'foia_forms', 'order' => 0, 'static_path' => '/documents/foia-request-form.pdf', 'name' => 'foia-request-form.pdf', 'mime' => 'application/pdf', 'bytes' => 91136],
            ['title' => 'Form of Acknowledgement by Information Officer', 'description' => 'Acknowledgement of a request by an information officer (Second Schedule, page 1483 of SI 229 of 2021)', 'category' => 'foia_forms', 'order' => 1, 'static_path' => '/documents/si-229-of-2021-foia-regulations.pdf#page=19', 'name' => 'si-229-of-2021-foia-regulations.pdf', 'mime' => 'application/pdf', 'bytes' => 550912],
            ['title' => 'FOIA Appeal Form', 'description' => 'Appeal against a decision of an information officer (Fourth Schedule, page 1483 of SI 229 of 2021)', 'category' => 'foia_forms', 'order' => 2, 'static_path' => '/documents/foia-appeal-form.pdf', 'name' => 'foia-appeal-form.pdf', 'mime' => 'application/pdf', 'bytes' => 86016],
            ['title' => 'Form of Subpoena', 'description' => 'Subpoena issued by the Commission (Fifth Schedule, page 1484 of SI 229 of 2021)', 'category' => 'foia_forms', 'order' => 3, 'static_path' => '/documents/si-229-of-2021-foia-regulations.pdf#page=20', 'name' => 'si-229-of-2021-foia-regulations.pdf', 'mime' => 'application/pdf', 'bytes' => 550912],
            ['title' => 'ZMC Service Charter', 'description' => 'Service standards, turnaround times, and commitments to stakeholders', 'category' => 'organizational_documents', 'order' => 0, 'static_path' => '/documents/zmc-service-charter.pdf', 'name' => 'zmc-service-charter.pdf', 'mime' => 'application/pdf', 'bytes' => 5033164],
            ['title' => 'ZMC Organogram', 'description' => 'Organizational structure chart of the Zimbabwe Media Commission', 'category' => 'organizational_documents', 'order' => 1, 'static_path' => '/documents/zmc-organogram.pdf', 'name' => 'zmc-organogram.pdf', 'mime' => 'application/pdf', 'bytes' => 1992294],
            ['title' => 'Zimbabwe Media Commission Act [Chapter 10:35]', 'description' => 'The enabling Act establishing the Zimbabwe Media Commission', 'category' => 'legislation', 'order' => 0, 'static_path' => '/documents/zmc-act-chapter-10-35.pdf', 'name' => 'zmc-act-chapter-10-35.pdf', 'mime' => 'application/pdf', 'bytes' => 637952],
            ['title' => 'Freedom of Information Act [Chapter 10:33]', 'description' => 'Act governing public access to information held by public bodies', 'category' => 'legislation', 'order' => 1, 'static_path' => '/documents/freedom-of-information-act-2020.pdf', 'name' => 'freedom-of-information-act-2020.pdf', 'mime' => 'application/pdf', 'bytes' => 1782579],
            ['title' => 'Constitution of Zimbabwe (2023)', 'description' => 'The Constitution of Zimbabwe, as amended up to 20 June 2023', 'category' => 'legislation', 'order' => 2, 'static_path' => '/documents/constitution-of-zimbabwe-2023.pdf', 'name' => 'constitution-of-zimbabwe-2023.pdf', 'mime' => 'application/pdf', 'bytes' => 1363148],
            ['title' => 'SI 229 of 2021 - Freedom of Information (General) Regulations', 'description' => 'Regulations governing access-to-information requests and appeals', 'category' => 'statutory_instruments', 'order' => 0, 'static_path' => '/documents/si-229-of-2021-foia-regulations.pdf', 'name' => 'si-229-of-2021-foia-regulations.pdf', 'mime' => 'application/pdf', 'bytes' => 550912],
            ['title' => 'SI 169C of 2002 - AIPPA Regulations', 'description' => 'Registration, Accreditation and Levy Regulations', 'category' => 'statutory_instruments', 'order' => 1, 'static_path' => '/documents/si-169c-of-2002.pdf', 'name' => 'si-169c-of-2002.pdf', 'mime' => 'application/pdf', 'bytes' => 9332326],
            ['title' => 'SI 10 of 2004 - AIPPA Amendment Regulations', 'description' => 'Amendment to the Registration, Accreditation and Levy Regulations', 'category' => 'statutory_instruments', 'order' => 2, 'static_path' => '/documents/si-10-of-2004.pdf', 'name' => 'si-10-of-2004.pdf', 'mime' => 'application/pdf', 'bytes' => 1992294],
        ];
    }

    public function up(): void
    {
        $now = now();
        foreach ($this->documents() as $doc) {
            $exists = DB::table('website_downloads')
                ->where('static_path', $doc['static_path'])
                ->where('title', $doc['title'])
                ->exists();
            if ($exists) {
                continue;
            }

            DB::table('website_downloads')->insert([
                'title' => $doc['title'],
                'description' => $doc['description'],
                'category' => $doc['category'],
                'display_order' => $doc['order'],
                'featured' => false,
                'file_path' => null,
                'static_path' => $doc['static_path'],
                'file_original_name' => $doc['name'],
                'file_mime' => $doc['mime'],
                'file_size_bytes' => $doc['bytes'],
                'is_published' => true,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Remove only the imported rows that were never replaced by an upload.
        foreach ($this->documents() as $doc) {
            DB::table('website_downloads')
                ->where('static_path', $doc['static_path'])
                ->where('title', $doc['title'])
                ->whereNull('file_path')
                ->delete();
        }
    }
};
