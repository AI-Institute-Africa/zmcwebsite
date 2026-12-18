<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApplicationNumberFormatTest extends TestCase
{
    public function test_press_card_number_is_ddmm_category_number_year(): void
    {
        $application = $this->makeApplication($this->makeUser(), [
            'application_type' => 'accreditation',
            'accreditation_category_code' => 'JE',
        ]);

        $number = $application->generateFormattedNumber();

        $this->assertMatchesRegularExpression('/^\d{4}JE\d{4}\d{2}$/', $number);
        $this->assertSame(now()->format('dm'), substr($number, 0, 4));
        $this->assertGreaterThanOrEqual(6283, (int) substr($number, 6, 4));
        $this->assertSame(now()->format('y'), substr($number, -2));
    }

    public function test_media_house_licence_number_uses_the_same_arrangement(): void
    {
        $application = $this->makeApplication($this->makeUser(), [
            'application_type' => 'registration',
            'media_house_category_code' => 'MN',
        ]);

        $number = $application->generateFormattedNumber();

        $this->assertMatchesRegularExpression('/^\d{4}MN\d{4}\d{2}$/', $number);
        $this->assertSame(now()->format('dm'), substr($number, 0, 4));
        $this->assertGreaterThanOrEqual(6283, (int) substr($number, 6, 4));
        $this->assertSame(now()->format('y'), substr($number, -2));
    }

    public function test_automatic_number_validator_accepts_the_new_format(): void
    {
        $service = new \App\Services\Credentials\AutomaticNumberGenerationService();

        $this->assertTrue($service->isValidAccreditationNumberFormat(now()->format('dm') . 'JE4567' . now()->format('y')));
        $this->assertFalse($service->isValidAccreditationNumberFormat('J1812456726E'));
    }
}
