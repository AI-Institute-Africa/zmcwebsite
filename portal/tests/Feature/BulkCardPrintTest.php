<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Region;
use Tests\TestCase;

class BulkCardPrintTest extends TestCase
{
    private function productionUser()
    {
        $production = $this->makeStaff('production');
        $region = Region::firstOrCreate(
            ['code' => 'harare'],
            ['name' => 'Harare', 'is_active' => true]
        );
        $production->assignedRegions()->attach($region->id);

        return $production;
    }

    public function test_print_all_prints_every_approved_card_and_moves_them_to_card_generated(): void
    {
        $production = $this->productionUser();
        $local = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRODUCTION_APPROVED,
            'journalist_scope' => 'local',
            'form_data' => ['first_name' => 'Tendai', 'surname' => 'Moyo', 'employer_name' => 'Daily News'],
        ]);
        $foreign = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRODUCTION_APPROVED,
            'journalist_scope' => 'foreign',
            'form_data' => ['first_name' => 'Anna', 'surname' => 'Smith', 'employer_name' => 'Reuters'],
        ]);
        $notApproved = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRODUCTION_QUEUE,
            'form_data' => ['first_name' => 'Not', 'surname' => 'Approved'],
        ]);
        $alreadyPrinted = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRINTED,
            'form_data' => ['first_name' => 'Already', 'surname' => 'Printed'],
        ]);

        $response = $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->post(route('staff.production.cards.print_all'));

        $response->assertOk()
            ->assertSee('Printing 2 approved cards', false)
            ->assertSee('Tendai Moyo')
            ->assertSee('Anna Smith')
            ->assertSee('card_local_2027.jpg', false)
            ->assertSee('card_foreign_2027.jpg', false)
            ->assertSee('id="rotateBack" checked', false)
            ->assertSee('<body class="rotate-back">', false)
            ->assertDontSee('Not Approved')
            ->assertDontSee('Already Printed');

        $this->assertSame(Application::CARD_GENERATED, $local->fresh()->status);
        $this->assertSame(Application::CARD_GENERATED, $foreign->fresh()->status);
        $this->assertSame(Application::PRODUCTION_QUEUE, $notApproved->fresh()->status);
        $this->assertSame(Application::PRINTED, $alreadyPrinted->fresh()->status);
        $this->assertNotNull($local->fresh()->accreditationRecord);

        // Running it again must not reprint the same cards.
        $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->post(route('staff.production.cards.print_all'))
            ->assertRedirect(route('staff.production.cards'));
    }

    public function test_print_all_only_includes_cards_in_the_users_regions(): void
    {
        $production = $this->productionUser();
        $mine = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRODUCTION_APPROVED,
            'collection_region' => 'harare',
            'form_data' => ['first_name' => 'Mine', 'surname' => 'Harare'],
        ]);
        $other = $this->makeApplication($this->makeUser(), [
            'status' => Application::PRODUCTION_APPROVED,
            'collection_region' => 'bulawayo',
            'form_data' => ['first_name' => 'Other', 'surname' => 'Bulawayo'],
        ]);

        $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->post(route('staff.production.cards.print_all'))
            ->assertOk()
            ->assertSee('Mine Harare')
            ->assertDontSee('Other Bulawayo');

        $this->assertSame(Application::PRODUCTION_APPROVED, $other->fresh()->status);
    }

    public function test_card_production_page_shows_the_print_all_button_with_the_count(): void
    {
        $production = $this->productionUser();
        $this->makeApplication($this->makeUser(), ['status' => Application::PRODUCTION_APPROVED]);

        $this->actingAs($production)
            ->withSession(['active_staff_role' => 'production'])
            ->get(route('staff.production.cards'))
            ->assertOk()
            ->assertSee('Print all approved cards (1)')
            ->assertSee(route('staff.production.cards.print_all'), false);
    }
}
