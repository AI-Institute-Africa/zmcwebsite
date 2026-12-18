<?php

namespace Tests\Feature;

use App\Support\DigitalIdCard;
use Tests\TestCase;

class DigitalIdCardTest extends TestCase
{
    public function test_digital_id_pdf_renders_and_is_attachable(): void
    {
        $user = $this->makeUser(['name' => 'Tendai Moyo']);
        $record = $this->makeRecord($user);

        $attachment = DigitalIdCard::attachment($record);

        $this->assertNotNull($attachment);
        $this->assertStringStartsWith('%PDF', $attachment['data']);
        $this->assertStringContainsString('ZMC-Digital-ID', $attachment['name']);
    }

    public function test_attachment_is_null_without_a_record(): void
    {
        $this->assertNull(DigitalIdCard::attachment(null));
    }

    public function test_id_number_is_the_same_in_the_officer_preview_and_the_digital_id(): void
    {
        $user = $this->makeUser();
        $application = $this->makeApplication($user, [
            'form_data' => ['national_reg_no' => '63-1234567X50', 'first_name' => 'Tendai', 'surname' => 'Moyo'],
        ]);
        $record = $this->makeRecord($user, ['application_id' => $application->id, 'id_number' => null]);

        $this->assertSame('63-1234567X50', \App\Support\PractitionerCard::idNumber($record));
        $this->assertSame('63-1234567X50', \App\Support\PractitionerCard::idNumberForApplication($application, $record));
        $this->assertSame('63-1234567X50', \App\Support\PractitionerCard::viewData($record, false)['idNumber']);
    }

    public function test_foreign_id_number_prefers_the_passport(): void
    {
        $user = $this->makeUser();
        $application = $this->makeApplication($user, [
            'journalist_scope' => 'foreign',
            'form_data' => ['passport_no' => 'AB123456', 'national_reg_no' => '63-9999999X00'],
        ]);
        $record = $this->makeRecord($user, ['application_id' => $application->id, 'id_number' => null]);

        $this->assertSame('AB123456', \App\Support\PractitionerCard::idNumber($record));
    }

    public function test_card_accreditation_number_matches_the_official_officer_record(): void
    {
        $user = $this->makeUser();
        $application = $this->makeApplication($user, [
            'form_data' => ['national_reg_no' => '63-OLD-0001'],
        ]);
        $record = $this->makeRecord($user, [
            'application_id' => $application->id,
            'accreditation_number' => 'J1812JE00012026',
            'certificate_no' => 'J1812JE00012026',
            'record_number' => 'J1812JE00012026',
        ]);

        $this->assertSame(
            'J1812JE00012026',
            \App\Support\PractitionerCard::accreditationNumber($application, $record)
        );
        $this->assertSame(
            'J1812JE00012026',
            \App\Support\PractitionerCard::viewData($record, false)['number']
        );
        $this->assertSame(
            'J1812JE00012026',
            \App\Support\PractitionerCard::viewData($record, false)['serial']
        );
        $this->assertStringContainsString(
            'J1812JE00012026',
            \App\Support\PractitionerCard::verifyUrl($record)
        );
    }

    public function test_officer_card_preview_uses_the_official_record_id_when_it_differs_from_the_old_form_value(): void
    {
        $user = $this->makeUser();
        $application = $this->makeApplication($user, [
            'form_data' => ['national_reg_no' => '63-OLD-0001', 'first_name' => 'Tendai', 'surname' => 'Moyo'],
        ]);
        $record = $this->makeRecord($user, [
            'application_id' => $application->id,
            'id_number' => '63-NEW-0001',
        ]);

        $this->assertSame('63-NEW-0001', \App\Support\PractitionerCard::idNumber($record));
        $this->assertSame('63-NEW-0001', \App\Support\PractitionerCard::idNumberForApplication($application, $record));
        $this->assertSame('63-NEW-0001', \App\Support\PractitionerCard::viewData($record, false)['idNumber']);
    }

    public function test_collection_reminder_sends_the_email_with_the_card(): void
    {
        config(['mail.from.address' => 'no-reply@zmc.org.zw', 'mail.from.name' => 'Zimbabwe Media Commission']);

        $user = $this->makeUser(['name' => 'Tendai Moyo']);
        $record = $this->makeRecord($user);

        $this->assertTrue((new \App\Services\NotificationService())->sendCollectionReminder($record, 'accreditation'));
    }
}
