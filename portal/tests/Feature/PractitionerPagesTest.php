<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Event;
use App\Models\MediaHouseStaff;
use Tests\TestCase;

class PractitionerPagesTest extends TestCase
{
    public function test_dashboard_renders_with_the_digital_id_card_and_without_complaints_or_recommendations(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user, ['expires_at' => now()->addDays(20)->toDateString()]);
        Complaint::create(['full_name' => 'X', 'email' => $user->email, 'type' => 'complaint', 'subject' => 'Late reply', 'message' => 'Detailed complaint text here', 'status' => 'open', 'reference_number' => 'COMP-1']);
        Event::create(['title' => 'Print journalism workshop', 'description' => 'Training for print reporters', 'starts_at' => now()->addDays(5), 'target_portal' => 'journalist', 'is_published' => true]);
        $org = $this->makeOrg(['name' => 'Daily News Ltd']);
        MediaHouseStaff::create(['media_house_user_id' => $org->id, 'journalist_user_id' => $user->id, 'status' => 'pending']);

        $this->actingAs($user)->get('/portal/accreditation/dashboard')
            ->assertOk()
            ->assertSee('Digital ID')
            ->assertSee(\App\Support\PractitionerCard::accreditationNumber($record->application, $record))
            ->assertSee('Organisation requests')
            ->assertSee('Daily News Ltd')
            ->assertSee('Next step')
            ->assertDontSee('Late reply')
            ->assertDontSee('Recommended events')
            ->assertDontSee('Request amendment');
    }

    public function test_digital_id_shows_details_and_a_qr_code(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user);

        $this->actingAs($user)->get('/portal/accreditation/digital-id')
            ->assertOk()
            ->assertSee(\App\Support\PractitionerCard::accreditationNumber($record->application, $record))
            ->assertSee($record->first_name . ' ' . $record->surname)
            ->assertSee('Daily News')
            ->assertSee('Valid From:')
            ->assertSee('To:')
            ->assertDontSee('Valid:</span>')
            ->assertSee($record->issued_at->format('d M. Y'))
            ->assertSee($record->expires_at->format('d M. Y'))
            ->assertSee('class="did-art-label did-art-valid-label">Valid From:</span>', false)
            ->assertSeeText('Digital ID')
            ->assertSee('/verify-accreditation?number=', false);
    }

    public function test_digital_id_without_an_accreditation_explains_why(): void
    {
        $this->actingAs($this->makeUser())->get('/portal/accreditation/digital-id')
            ->assertOk()->assertSee('Digital ID is not available yet');
    }

    public function test_my_accreditation_page_shows_status_and_renewal_state(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user, ['expires_at' => now()->addDays(10)->toDateString()]);

        $this->actingAs($user)->get('/portal/accreditation/my-accreditation')
            ->assertOk()
            ->assertSee(\App\Support\PractitionerCard::accreditationNumber($record->application, $record))
            ->assertSee('expires in 10')
            ->assertSee('Renew accreditation');
    }

    public function test_my_accreditation_page_for_a_user_without_a_record(): void
    {
        $this->actingAs($this->makeUser())->get('/portal/accreditation/my-accreditation')
            ->assertOk()->assertSee("don't have an accreditation record", false);
    }

    public function test_practitioners_no_longer_have_a_complaints_page_or_sidebar_link(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/portal/accreditation/complaints')->assertNotFound();
        $this->actingAs($user)->get('/portal/accreditation/dashboard')
            ->assertOk()
            ->assertDontSee('accreditation/complaints', false);
    }

    public function test_settings_has_no_integrations_tab_and_notices_link_to_the_website(): void
    {
        $user = $this->makeUser();
        \App\Models\Notice::create(['title' => 'Window open', 'body' => '<p>Apply now</p>', 'is_published' => true, 'published_at' => now()->subHour()]);

        $this->actingAs($user)->get('/portal/accreditation/settings')->assertOk()->assertDontSee('Integrations');
        $this->actingAs($user)->get('/portal/accreditation/notices')
            ->assertOk()
            ->assertSee('Window open')
            ->assertSee(rtrim((string) config('app.website_url'), '/') . '/notices/', false);
    }

    public function test_digital_id_is_filled_from_the_application_when_the_record_is_blank(): void
    {
        $user = $this->makeUser();
        $app = $this->makeApplication($user, ['form_data' => ['first_name' => 'Chipo', 'surname' => 'Ncube', 'media_org' => 'Daily News']]);
        $record = \App\Models\AccreditationRecord::create([
            'holder_user_id' => $user->id, 'application_id' => $app->id, 'certificate_no' => 'J0101000126S', 'record_number' => 'J0101000126S',
            'status' => 'active', 'issued_at' => now(), 'expires_at' => now()->endOfYear(), 'qr_token' => 'tok',
        ]);

        $this->actingAs($user)->get('/portal/accreditation/digital-id')
            ->assertOk()
            ->assertSee('Chipo Ncube')
            ->assertSee('Daily News')
            ->assertSee('J0101000126S')
            ->assertSee('Download PDF');
    }

    public function test_renewal_form_is_prefilled_from_the_accreditation_record(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user, ['first_name' => 'Chipo', 'surname' => 'Ncube', 'physical_address' => '12 Samora Machel Ave']);

        $this->actingAs($user)->get('/portal/accreditation/renewal')
            ->assertOk()
            ->assertSee('Chipo')
            ->assertSee('12 Samora Machel Ave')
            ->assertSee($record->accreditation_number)
            ->assertSee('Contact person');
    }

    public function test_complaint_status_change_notifies_the_practitioner(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $user = $this->makeUser();
        $complaint = Complaint::create(['full_name' => 'Me', 'email' => $user->email, 'type' => 'complaint', 'subject' => 'S', 'message' => 'Detailed complaint text here', 'status' => 'open', 'reference_number' => 'COMP-N']);
        $staff = $this->makeStaff('complaints_officer');

        $this->actingAs($staff)->withSession(['active_staff_role' => 'complaints_officer'])
            ->patch(route('staff.research.update', $complaint), ['status' => 'resolved', 'priority' => 'normal']);

        \Illuminate\Support\Facades\Notification::assertSentTo($user, \App\Notifications\ComplaintStatusNotification::class);
    }
}
