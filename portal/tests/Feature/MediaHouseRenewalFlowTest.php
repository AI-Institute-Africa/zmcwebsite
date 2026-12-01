<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\RenewalApplication;
use Tests\TestCase;

/** The live media-house AP5 flow: select type, look up, confirm particulars, declare, pay. */
class MediaHouseRenewalFlowTest extends TestCase
{
    private function registered(): array
    {
        $org = $this->makeOrg(['name' => 'Daily News Ltd']);
        $original = $this->makeApplication($org, [
            'application_type' => 'registration', 'form_type' => 'AP1', 'status' => Application::ISSUED,
            'media_house_category_code' => 'MN', 'journalist_scope' => null,
            'form_data' => [
                'organization_name' => 'Daily News (Pvt) Ltd', 'head_office_address' => '12 Samora Machel Ave, Harare', 'postal_address' => 'P.O. Box 100, Harare',
                'contact_name' => 'Tendai', 'contact_surname' => 'Moyo', 'contact_address' => '14 Second St, Harare', 'contact_phone_country_code' => '+263', 'contact_phone' => '771234567',
            ],
        ]);

        return [$org, $original];
    }

    private function startAndLookup($org, $original, string $type = 'renewal'): RenewalApplication
    {
        $this->actingAs($org)->post('/media-house/registration/renewals/select-type', ['renewal_type' => $type]);
        $renewal = RenewalApplication::where('applicant_user_id', $org->id)->latest('id')->first();
        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/lookup", ['registration_number' => $original->reference]);

        return $renewal->fresh();
    }

    private function declaration(array $over = []): array
    {
        return array_merge([
            'contact_person' => 'Tendai Moyo', 'contact_phone' => '+263 771234567', 'contact_address' => '14 Second St, Harare',
            'signatory_name' => 'A. Owner', 'editor_publisher_name' => 'E. Ditor', 'editor_publisher_confirmed' => '1', 'declaration_confirmed' => '1',
        ], $over);
    }

    public function test_replacement_choice_is_actually_stored(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original, 'replacement');

        $this->assertSame('replacement', $renewal->request_type, 'the replacement/renewal choice must not be silently dropped');
        $this->assertSame('found', $renewal->lookup_status);
    }

    public function test_confirm_step_shows_the_registered_particulars(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original);

        $this->actingAs($org)->get("/media-house/registration/renewals/{$renewal->id}/confirm")->assertOk()
            ->assertSee('Daily News (Pvt) Ltd')
            ->assertSee('Mass media service')
            ->assertSee('National media service publishing newspaper')
            ->assertSee('12 Samora Machel Ave, Harare')
            ->assertSee('P.O. Box 100, Harare')
            ->assertSee('Tendai Moyo')
            // contact defaults are pre-filled into the declaration form
            ->assertSee('value="14 Second St, Harare"', false)
            ->assertSee('Editor/Publisher');
    }

    public function test_no_changes_path_requires_the_declaration_and_stores_it(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original);

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/confirm-no-changes", [])
            ->assertSessionHasErrors(['contact_person', 'signatory_name', 'editor_publisher_name', 'editor_publisher_confirmed', 'declaration_confirmed']);
        $this->assertNull($renewal->fresh()->declaration);

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/confirm-no-changes", $this->declaration(['editor_publisher_confirmed' => '']))
            ->assertSessionHasErrors('editor_publisher_confirmed');

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/confirm-no-changes", $this->declaration())
            ->assertRedirect(route('mediahouse.renewals.payment', $renewal));

        $fresh = $renewal->fresh();
        $this->assertSame('renewal_confirmed_no_changes', $fresh->status);
        $this->assertFalse($fresh->has_changes);
        $this->assertSame('A. Owner', $fresh->declaration['signatory_name']);
        $this->assertSame('E. Ditor', $fresh->declaration['editor_publisher_name']);
        $this->assertTrue($fresh->declaration['editor_publisher_confirmed']);
        $this->assertTrue($fresh->declaration['policies_accepted']);
        $this->assertNotEmpty($fresh->declaration['declared_at']);
    }

    public function test_changes_path_stores_the_changes_and_the_declaration(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original);

        $payload = ['changes' => [['field_name' => 'Head office address', 'old_value' => '12 Samora Machel Ave', 'new_value' => '1 New Rd']]];

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/submit-changes", $payload)
            ->assertSessionHasErrors(['signatory_name', 'declaration_confirmed']);
        $this->assertSame(0, $renewal->changeRequests()->count(), 'nothing is saved when the declaration is missing');

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/submit-changes", $payload + $this->declaration())
            ->assertRedirect(route('mediahouse.renewals.payment', $renewal));

        $fresh = $renewal->fresh();
        $this->assertTrue($fresh->has_changes);
        $this->assertSame(1, $fresh->changeRequests()->count());
        $this->assertSame('A. Owner', $fresh->declaration['signatory_name']);
    }

    public function test_declaration_is_shown_on_the_applicant_page_and_the_staff_view(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original);
        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/confirm-no-changes", $this->declaration());

        $this->actingAs($org)->get("/media-house/registration/renewals/{$renewal->id}")->assertOk()
            ->assertSee('Declaration')->assertSee('A. Owner')->assertSee('E. Ditor')->assertSee('(endorsed)');

        $html = view('staff.officer.renewal_production_show', ['renewal' => $renewal->fresh()->load(['applicant', 'originalApplication', 'changeRequests'])])->render();
        $this->assertStringContainsString('AP5 declaration', $html);
        $this->assertStringContainsString('A. Owner', $html);
    }

    public function test_someone_elses_renewal_cannot_be_confirmed(): void
    {
        [$org, $original] = $this->registered();
        $renewal = $this->startAndLookup($org, $original);

        $this->actingAs($this->makeOrg())->post("/media-house/registration/renewals/{$renewal->id}/confirm-no-changes", $this->declaration())->assertForbidden();
    }

    public function test_lookup_works_with_an_issued_registration_number(): void
    {
        [$org, $original] = $this->registered();
        \Illuminate\Support\Facades\DB::table('registration_numbers')->insert([
            'application_id' => $original->id, 'registration_number' => 'ZMC-REG-2026-0042', 'format' => 'ZMC-REG-{Y}-{S}', 'issue_date' => now()->toDateString(),
            'issue_year' => (int) now()->year, 'category_code' => 'MN', 'sequence_number' => 42, 'status' => 'active', 'valid_from' => now()->toDateString(),
            'organization_name' => 'Daily News (Pvt) Ltd', 'organization_type' => 'media_house', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($org)->post('/media-house/registration/renewals/select-type', ['renewal_type' => 'renewal']);
        $renewal = RenewalApplication::where('applicant_user_id', $org->id)->latest('id')->first();

        $this->actingAs($org)->post("/media-house/registration/renewals/{$renewal->id}/lookup", ['registration_number' => 'zmc-reg-2026-0042'])
            ->assertRedirect(route('mediahouse.renewals.confirm', $renewal));
        $this->assertSame('found', $renewal->fresh()->lookup_status);
        $this->assertSame($original->id, (int) $renewal->fresh()->original_application_id);
    }

    public function test_lookup_does_not_find_another_media_houses_registration(): void
    {
        [$org, $original] = $this->registered();
        $rival = $this->makeOrg();

        $this->actingAs($rival)->post('/media-house/registration/renewals/select-type', ['renewal_type' => 'renewal']);
        $renewal = RenewalApplication::where('applicant_user_id', $rival->id)->latest('id')->first();

        $this->actingAs($rival)->post("/media-house/registration/renewals/{$renewal->id}/lookup", ['registration_number' => $original->reference])
            ->assertSessionHas('error');
        $this->assertSame('not_found', $renewal->fresh()->lookup_status);
    }
}
