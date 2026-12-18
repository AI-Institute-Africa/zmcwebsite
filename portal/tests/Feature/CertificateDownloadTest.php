<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Region;
use Tests\TestCase;

class CertificateDownloadTest extends TestCase
{
    public function test_certificate_can_be_redownloaded_as_pdf(): void
    {
        $applicant = $this->makeUser(['profile_data' => ['portal' => 'mass_media']]);
        $production = $this->makeStaff('production');
        $region = Region::create(['name' => 'Harare', 'code' => 'harare', 'is_active' => true]);
        $production->assignedRegions()->attach($region->id);

        $application = $this->makeApplication($applicant, [
            'application_type' => 'registration',
            'status' => Application::CERT_GENERATED,
            'form_data' => [
                'entity_name' => 'Daily Test News',
                'contact_person_email' => 'contact@test.dev',
            ],
        ]);

        $response = $this->actingAs($production)->withSession(['active_staff_role' => 'production'])
            ->get(route('staff.production.applications.certificate.download', $application));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_certificate_download_can_be_filled_and_submitted(): void
    {
        $applicant = $this->makeUser(['profile_data' => ['portal' => 'mass_media']]);
        $production = $this->makeStaff('production');
        $region = Region::create(['name' => 'Harare', 'code' => 'harare', 'is_active' => true]);
        $production->assignedRegions()->attach($region->id);

        $application = $this->makeApplication($applicant, [
            'application_type' => 'registration',
            'status' => Application::CERT_GENERATED,
        ]);

        $response = $this->actingAs($production)->withSession(['active_staff_role' => 'production'])
            ->post(route('staff.production.applications.certificate.download', $application), [
                'certificate_payload' => [
                    'org_name' => 'Filled Media House',
                    'category' => 'Community Media',
                    'reg_no' => 'RCT-2026-00099',
                    'issue_date' => '2026-12-18',
                    'valid_until' => '2031-12-18',
                    'right_sign_title' => 'EXECUTIVE SECRETARY',
                ],
            ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertSame('Filled Media House', $application->fresh()->form_data['certificate_edits']['org_name'] ?? null);
    }
}
