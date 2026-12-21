<?php

namespace Tests\Feature;

use App\Models\Region;
use App\Models\User;
use Tests\TestCase;

class AccreditedJournalistsPageTest extends TestCase
{
    private function officer(): User
    {
        $officer = $this->makeStaff('accreditation_officer');
        $region = Region::create(['name' => 'Harare', 'code' => 'harare', 'is_active' => true]);
        $officer->assignedRegions()->attach($region->id);

        return $officer;
    }

    public function test_expired_practitioners_are_hidden_and_headers_are_the_new_ones(): void
    {
        $holder = $this->makeUser();
        $this->makeRecord($holder, ['first_name' => 'ZqaActive', 'surname' => 'Holder', 'expires_at' => now()->addMonth()]);
        $this->makeRecord($holder, ['first_name' => 'ZqaExpired', 'surname' => 'Holder', 'expires_at' => now()->subDay()]);

        $this->actingAs($this->officer())->withSession(['active_staff_role' => 'accreditation_officer'])
            ->get(route('staff.officer.records.accredited-journalists'))
            ->assertOk()
            ->assertSee('Name')
            ->assertSee('Category')
            ->assertSee('Region')
            ->assertSee('Country')
            ->assertSee('Approved On')
            ->assertSee('Valid Until')
            ->assertSee('ZqaActive')
            ->assertDontSee('ZqaExpired');
    }

    public function test_region_filter_and_csv_export(): void
    {
        $holder = $this->makeUser();
        $this->makeRecord($holder, ['first_name' => 'Local', 'surname' => 'One', 'nationality' => 'Zimbabwean', 'expires_at' => now()->addMonth()]);
        $this->makeRecord($holder, ['first_name' => 'Foreign', 'surname' => 'Two', 'nationality' => 'Kenyan', 'expires_at' => now()->addMonth()]);

        $officer = $this->officer();
        $this->actingAs($officer)->withSession(['active_staff_role' => 'accreditation_officer'])
            ->get(route('staff.officer.records.accredited-journalists', ['scope' => 'foreign', 'tab' => '']))
            ->assertOk()
            ->assertSee('Foreign Two')
            ->assertDontSee('Local One');

        $response = $this->actingAs($officer)->withSession(['active_staff_role' => 'accreditation_officer'])
            ->get(route('staff.officer.records.export', ['type' => 'journalists', 'format' => 'csv']));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Name,Category,Region,Country', $csv);
        $this->assertStringContainsString('Approved On', $csv);
        $this->assertStringContainsString('Valid Until', $csv);
    }
}
