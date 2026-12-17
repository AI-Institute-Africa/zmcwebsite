<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Support\MediaHouseNotifier;
use Tests\TestCase;

class MediaHouseNotifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.from.address' => 'no-reply@zmc.org.zw', 'mail.from.name' => 'Zimbabwe Media Commission']);
    }

    private function mediaHouseApplication(): Application
    {
        $user = $this->makeUser(['name' => 'Media House Account', 'email' => 'account-' . uniqid() . '@test.dev']);

        return $this->makeApplication($user, [
            'application_type' => 'registration',
            'form_data' => [
                'contact_person_name' => 'Tendai Contact',
                'contact_person_email' => 'contact-' . uniqid() . '@test.dev',
                'entity_name' => 'Daily Test News',
            ],
        ]);
    }

    public function test_contact_person_email_is_preferred(): void
    {
        $application = $this->mediaHouseApplication();

        $this->assertSame(
            $application->form_data['contact_person_email'],
            MediaHouseNotifier::contactEmail($application)
        );
    }

    public function test_payment_confirmation_is_emailed_once(): void
    {
        $application = $this->mediaHouseApplication();

        $this->assertTrue(MediaHouseNotifier::sendPaymentConfirmation($application));
        $this->assertNotNull($application->fresh()->payment_confirmation_email_sent_at);
        $this->assertFalse(MediaHouseNotifier::sendPaymentConfirmation($application->fresh()));
    }

    public function test_certificate_payload_uses_application_details(): void
    {
        $application = $this->mediaHouseApplication();

        $payload = MediaHouseNotifier::certificatePayload($application);

        $this->assertSame('Daily Test News', $payload['org_name']);
        $this->assertNotEmpty($payload['reg_no']);
        $this->assertArrayHasKey('qr_value', $payload);
    }

    public function test_certificate_soft_copy_is_emailed_once(): void
    {
        $application = $this->mediaHouseApplication();

        $this->assertTrue(MediaHouseNotifier::sendCertificateSoftCopy($application));
        $this->assertNotNull($application->fresh()->certificate_email_sent_at);
        $this->assertFalse(MediaHouseNotifier::sendCertificateSoftCopy($application->fresh()));
    }
}
