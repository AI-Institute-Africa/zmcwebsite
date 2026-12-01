<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Event;
use App\Models\MediaHouseStaff;
use Tests\TestCase;

class PractitionerPagesTest extends TestCase
{
    public function test_dashboard_renders_with_the_new_cards(): void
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
            ->assertSee($record->accreditation_number)
            ->assertSee('Late reply')
            ->assertSee('Print journalism workshop')
            ->assertSee('Workshop')
            ->assertSee('Organisation requests')
            ->assertSee('Daily News Ltd');
    }

    public function test_digital_id_shows_details_and_a_qr_code(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user);

        $this->actingAs($user)->get('/portal/accreditation/digital-id')
            ->assertOk()
            ->assertSee($record->accreditation_number)
            ->assertSee('data:image/png;base64', false)
            ->assertSee('/verify-accreditation?number=', false);
    }

    public function test_digital_id_without_an_accreditation_explains_why(): void
    {
        $this->actingAs($this->makeUser())->get('/portal/accreditation/digital-id')
            ->assertOk()->assertSee('do not have an active accreditation');
    }

    public function test_my_accreditation_page_shows_status_and_renewal_state(): void
    {
        $user = $this->makeUser();
        $record = $this->makeRecord($user, ['expires_at' => now()->addDays(10)->toDateString()]);

        $this->actingAs($user)->get('/portal/accreditation/my-accreditation')
            ->assertOk()
            ->assertSee($record->accreditation_number)
            ->assertSee('expires in 10 day')
            ->assertSee('Renew accreditation');
    }

    public function test_my_accreditation_page_for_a_user_without_a_record(): void
    {
        $this->actingAs($this->makeUser())->get('/portal/accreditation/my-accreditation')
            ->assertOk()->assertSee("don't have an accreditation record", false);
    }

    public function test_complaints_page_lists_only_the_users_own_complaints(): void
    {
        $user = $this->makeUser();
        Complaint::create(['full_name' => 'Me', 'email' => strtoupper($user->email), 'type' => 'complaint', 'subject' => 'Mine one', 'message' => 'Detailed complaint text here', 'status' => 'in_progress', 'reference_number' => 'COMP-A']);
        Complaint::create(['full_name' => 'Other', 'email' => 'someone-else@test.dev', 'type' => 'complaint', 'subject' => 'Not mine', 'message' => 'Detailed complaint text here', 'status' => 'open', 'reference_number' => 'COMP-B']);

        $this->actingAs($user)->get('/portal/accreditation/complaints')
            ->assertOk()->assertSee('Mine one')->assertDontSee('Not mine');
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
