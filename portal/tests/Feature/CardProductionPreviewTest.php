<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Region;
use Tests\TestCase;

class CardProductionPreviewTest extends TestCase
{
    public function test_card_details_remain_editable_and_can_be_saved_after_generation(): void
    {
        $applicant = $this->makeUser();
        $production = $this->makeStaff('production');
        $region = Region::create([
            'name' => 'Harare',
            'code' => 'harare',
            'is_active' => true,
        ]);
        $production->assignedRegions()->attach($region->id);

        $application = $this->makeApplication($applicant, [
            'status' => Application::CARD_GENERATED,
            'collection_region' => 'harare',
            'form_data' => [
                'first_name' => 'Tendai',
                'surname' => 'Moyo',
                'card_edits' => ['name' => 'Tendai Moyo'],
            ],
        ]);
        $this->makeRecord($applicant, [
            'application_id' => $application->id,
            'accreditation_number' => 'OFFICIAL-CARD-123',
        ]);

        $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->get(route('staff.production.applications.card.preview', $application))
            ->assertOk()
            ->assertSee('Save changes')
            ->assertSee('card_payload[category]', false)
            ->assertSee(route('staff.production.applications.card.print_duplex', $application), false)
            ->assertSee('top: 44.5%', false)
            ->assertSee('.zmc-tpl-front .tpl-name-row .tpl-val{font-size:2.45cqw;font-weight:900;line-height:1.12}', false)
            ->assertDontSee('font-size:7cqw!important', false)
            ->assertDontSee('border-bottom: 1px solid rgba(17,17,17,.12)', false);

        $response = $this->post(route('staff.production.applications.card.save', $application), [
            'template' => 'zmc_2027',
            'card_payload' => [
                'name' => 'Tendai Moyo Updated',
                'scope' => 'LOCAL',
                'designation' => 'Senior Reporter',
                'organisation' => 'Daily News',
                'category' => 'JE',
                'accreditation_id' => 'NOT-OFFICIAL',
                'valid_to' => '2099-12-31',
            ],
        ]);

        $response->assertRedirect(route('staff.production.applications.card.preview', $application));
        $saved = $application->fresh();
        $this->assertSame(Application::CARD_GENERATED, $saved->status);
        $this->assertSame('Tendai Moyo Updated', $saved->form_data['card_edits']['name']);
        $this->assertSame('JE', $saved->form_data['card_edits']['category']);
        $this->assertArrayNotHasKey('accreditation_id', $saved->form_data['card_edits']);
        $this->assertArrayNotHasKey('valid_to', $saved->form_data['card_edits']);

        $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->get(route('staff.production.applications.card.preview', $application))
            ->assertOk()
            ->assertSee('Tendai Moyo Updated')
            ->assertSee(now()->format('d M. Y'))
            ->assertSee('Valid From:')
            ->assertSee('To:')
            ->assertDontSee('Valid:</strong>')
            ->assertDontSee('Local media practitioner employed on full-time basis')
            ->assertDontSee('CARD NO.')
            ->assertSee('class="tpl-validity-label">Valid From:</strong>', false)
            ->assertSee('class="tpl-validity-range">', false)
            ->assertSee('OFFICIAL-CARD-123');

        $printResponse = $this->post(route('staff.production.applications.card.print_duplex', $application), [
            'template' => 'zmc_2027',
            'card_payload' => [
                'name' => 'Tendai Moyo Updated',
                'scope' => 'LOCAL',
                'designation' => 'Senior Reporter',
                'organisation' => 'Daily News',
                'category' => 'JE',
                'accreditation_id' => 'NOT-OFFICIAL',
                'valid_to' => '2099-12-31',
            ],
        ]);

        $printResponse->assertOk()
            ->assertSee('Tendai Moyo Updated')
            ->assertSee('Daily News')
            ->assertSee('Valid From:')
            ->assertSee('To:')
            ->assertDontSee('Valid:</strong>')
            ->assertDontSee('Local media practitioner employed on full-time basis')
            ->assertDontSee('CARD NO.')
            ->assertSee('class="front-valid-label">Valid From:</strong>', false)
            ->assertSee('class="front-valid-range">', false)
            ->assertSee('top:44.5%', false)
            ->assertSee('.front-row.name .front-value{font-size:2.1mm;font-weight:900;line-height:1.12}', false)
            ->assertDontSee('font-size:6.2mm!important', false)
            ->assertDontSee('border-bottom:.12mm solid rgba(17,17,17,.14)', false)
            ->assertSee('OFFICIAL-CARD-123')
            ->assertDontSee('NOT-OFFICIAL')
            ->assertDontSee('2099-12-31');
    }
}
