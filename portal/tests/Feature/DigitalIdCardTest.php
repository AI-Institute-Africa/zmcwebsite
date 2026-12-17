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

    public function test_collection_reminder_sends_the_email_with_the_card(): void
    {
        config(['mail.from.address' => 'no-reply@zmc.org.zw', 'mail.from.name' => 'Zimbabwe Media Commission']);

        $user = $this->makeUser(['name' => 'Tendai Moyo']);
        $record = $this->makeRecord($user);

        $this->assertTrue((new \App\Services\NotificationService())->sendCollectionReminder($record, 'accreditation'));
    }
}
