<?php

namespace Tests\Feature;

use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\MediaHouseStaff;
use App\Notifications\StaffLeftOrganisationNotification;
use App\Notifications\StaffLinkNotification;
use App\Services\ApplicationRiskSummary;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrgStaffFlowTest extends TestCase
{
    private function link(string $status = 'active'): array
    {
        $org = $this->makeOrg(['name' => 'Daily News Ltd']);
        $practitioner = $this->makeUser();
        $record = $this->makeRecord($practitioner);
        $staff = MediaHouseStaff::create(['media_house_user_id' => $org->id, 'journalist_user_id' => $practitioner->id, 'status' => $status, 'role' => 'Reporter']);

        return [$org, $practitioner, $record, $staff];
    }

    public function test_linking_creates_a_pending_request_and_notifies_the_practitioner(): void
    {
        Notification::fake();
        $org = $this->makeOrg();
        $practitioner = $this->makeUser();

        $this->actingAs($org)->post('/media-house/registration/staff-members/link', ['email' => $practitioner->email, 'role' => 'Reporter'])
            ->assertRedirect();

        $this->assertDatabaseHas('media_house_staff', ['media_house_user_id' => $org->id, 'journalist_user_id' => $practitioner->id, 'status' => 'pending']);
        Notification::assertSentTo($practitioner, StaffLinkNotification::class);
    }

    public function test_organisation_cannot_see_the_digital_id_until_the_practitioner_accepts(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link('pending');

        $this->actingAs($org)->get("/media-house/registration/staff-members/{$staff->id}/digital-id")->assertForbidden();

        $this->actingAs($practitioner)->post("/portal/accreditation/org-links/{$staff->id}/respond", ['decision' => 'accept'])->assertRedirect();
        $this->assertSame('active', $staff->fresh()->status);

        $this->actingAs($org)->get("/media-house/registration/staff-members/{$staff->id}/digital-id")
            ->assertOk()->assertSee(
                \App\Support\PractitionerCard::accreditationNumber($record->application, $record)
            );
    }

    public function test_only_the_practitioner_can_answer_the_request(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link('pending');

        $this->actingAs($org)->post("/portal/accreditation/org-links/{$staff->id}/respond", ['decision' => 'accept']);
        $this->assertSame('pending', $staff->fresh()->status);

        $other = $this->makeUser();
        $this->actingAs($other)->post("/portal/accreditation/org-links/{$staff->id}/respond", ['decision' => 'accept'])->assertForbidden();
        $this->assertSame('pending', $staff->fresh()->status);

        $this->actingAs($practitioner)->post("/portal/accreditation/org-links/{$staff->id}/respond", ['decision' => 'decline']);
        $this->assertSame('declined', $staff->fresh()->status);
    }

    public function test_another_organisation_cannot_view_a_staff_members_id(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();
        $rival = $this->makeOrg();

        $this->actingAs($rival)->get("/media-house/registration/staff-members/{$staff->id}/digital-id")->assertForbidden();
    }

    public function test_starting_a_renewal_records_the_organisation_as_payer(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();

        $res = $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/renew");
        $app = Application::where('applicant_user_id', $practitioner->id)->where('request_type', 'renewal')->latest('id')->first();

        $this->assertNotNull($app, 'a renewal application is created for the practitioner');
        $res->assertRedirect(route('mediahouse.staff.renewals.pay', $app));
        $this->assertSame($org->id, (int) $app->form_data['paid_by_media_house_user_id']);
        $this->assertFalse((bool) $app->is_draft);
        $this->assertSame(Application::SUBMITTED, $app->status);
        $this->assertStringStartsWith('AP5-', $app->reference);
        $this->assertSame($record->accreditation_number, $app->form_data['accreditation_number']);

        $this->actingAs($org)->get(route('mediahouse.staff.renewals.pay', $app))
            ->assertOk()->assertSee($practitioner->name)->assertSee('USD')->assertSee('Pay with Paynow');

        // Starting again must not create a second renewal.
        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/renew");
        $this->assertSame(1, Application::where('applicant_user_id', $practitioner->id)->where('request_type', 'renewal')->count());
    }

    public function test_pay_page_is_only_for_the_paying_organisation(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();
        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/renew");
        $app = Application::where('applicant_user_id', $practitioner->id)->where('request_type', 'renewal')->first();

        $this->actingAs($this->makeOrg())->get(route('mediahouse.staff.renewals.pay', $app))->assertForbidden();
    }

    public function test_paynow_initiation_is_refused_to_unrelated_users(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();
        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/renew");
        $app = Application::where('applicant_user_id', $practitioner->id)->where('request_type', 'renewal')->first();

        $stranger = $this->makeOrg();
        $this->actingAs($stranger)->postJson("/payments/{$app->id}/initiate", ['currency' => 'USD'])->assertStatus(403);

        // The organisation that started it is authorised: it gets past the authorisation check
        // (the gateway itself is not configured in tests, so anything but 403 is correct here).
        $status = $this->actingAs($org)->postJson("/payments/{$app->id}/initiate", ['currency' => 'USD'])->status();
        $this->assertNotSame(403, $status, 'the paying organisation must not be refused');
    }

    public function test_paynow_initiation_refuses_anonymous_requests_cleanly(): void
    {
        $practitioner = $this->makeUser();
        $app = $this->makeApplication($practitioner, ['request_type' => 'renewal']);

        $status = $this->postJson("/payments/{$app->id}/initiate", ['currency' => 'USD'])->status();
        $this->assertContains($status, [401, 403], "anonymous request returned {$status}");
    }

    public function test_reporting_departure_flags_the_record_and_notifies(): void
    {
        Notification::fake();
        [$org, $practitioner, $record, $staff] = $this->link();
        $officer = $this->makeStaff('accreditation_officer');

        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/left", [
            'left_on' => now()->subDays(3)->toDateString(), 'left_reason' => 'resigned', 'left_note' => 'Moved abroad',
        ])->assertRedirect();

        $staff->refresh();
        $this->assertSame('left', $staff->status);
        $this->assertSame('resigned', $staff->left_reason);
        $this->assertSame($org->id, (int) $record->fresh()->meta['employer_left']['media_house_user_id']);

        Notification::assertSentTo($officer, StaffLeftOrganisationNotification::class);
        Notification::assertSentTo($practitioner, StaffLeftOrganisationNotification::class);

        // After leaving, the organisation loses access to the ID.
        $this->actingAs($org)->get("/media-house/registration/staff-members/{$staff->id}/digital-id")->assertForbidden();
    }

    public function test_cannot_report_a_pending_link_as_left_and_future_dates_are_rejected(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link('pending');
        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/left", ['left_on' => now()->toDateString(), 'left_reason' => 'resigned']);
        $this->assertSame('pending', $staff->fresh()->status);

        $staff->update(['status' => 'active']);
        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/left", ['left_on' => now()->addDay()->toDateString(), 'left_reason' => 'resigned'])
            ->assertSessionHasErrors('left_on');
        $this->assertSame('active', $staff->fresh()->status);
    }

    public function test_risk_summary_includes_the_employer_departure_flag(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();
        $app = $this->makeApplication($practitioner, ['request_type' => 'renewal']);

        $this->assertSame('low', app(ApplicationRiskSummary::class)->summarize($app)['level']);

        $this->actingAs($org)->post("/media-house/registration/staff-members/{$staff->id}/left", ['left_on' => now()->subDay()->toDateString(), 'left_reason' => 'dismissed']);

        $summary = app(ApplicationRiskSummary::class)->summarize($app->fresh());
        $this->assertSame(25, $summary['score']);
        $this->assertStringContainsString('left', $summary['signals'][0]['label']);
    }

    public function test_staff_list_page_renders_with_status_and_payments_sections(): void
    {
        [$org, $practitioner, $record, $staff] = $this->link();
        $this->actingAs($org)->get('/media-house/registration/staff-members')
            ->assertOk()->assertSee($practitioner->name)->assertSee($record->accreditation_number)
            ->assertSee('Renew &amp; pay', false);
    }
}
