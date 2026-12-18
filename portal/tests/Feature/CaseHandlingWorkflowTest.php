<?php

namespace Tests\Feature;

use App\Models\AppealCommunication;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Single-owner handling of complaints and FOIA appeals, signed responses and
 * PDF downloads of the submitted forms.
 */
class CaseHandlingWorkflowTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.from.address' => 'no-reply@zmc.org.zw', 'mail.from.name' => 'Zimbabwe Media Commission']);
    }

    private function complaint(): Complaint
    {
        return Complaint::create([
            'type' => 'complaint', 'full_name' => 'Jane Doe', 'email' => 'jane@example.com',
            'subject' => 'Broadcast breach', 'message' => 'A detailed complaint about a broadcast.',
            'status' => 'open', 'reference_number' => 'COMP-TEST-1',
        ]);
    }

    private function appeal(): Complaint
    {
        return Complaint::create([
            'type' => 'appeal', 'full_name' => 'John Moyo', 'email' => 'john@example.com',
            'subject' => 'FOIA refusal', 'message' => 'The ministry refused to release the minutes.',
            'status' => 'open', 'payment_status' => 'paid', 'reference_number' => 'ZMC/FOIA/TEST/1',
        ]);
    }

    public function test_first_officer_claims_a_complaint_and_others_cannot_take_it(): void
    {
        $complaint = $this->complaint();
        $first = $this->makeStaff('complaints_officer');
        $second = $this->makeStaff('complaints_officer');

        $this->actingAs($first)->withSession(['active_staff_role' => 'complaints_officer'])
            ->patch(route('staff.research.update', $complaint), ['status' => 'in_progress', 'priority' => 'normal'])
            ->assertRedirect();

        $complaint->refresh();
        $this->assertSame($first->id, $complaint->handled_by);
        $this->assertNotNull($complaint->claimed_at);

        $this->actingAs($second)->withSession(['active_staff_role' => 'complaints_officer'])
            ->patch(route('staff.research.update', $complaint), ['status' => 'resolved', 'priority' => 'normal'])
            ->assertRedirect(route('staff.login'));

        $this->assertSame('in_progress', $complaint->fresh()->status);
    }

    public function test_complaint_reply_is_signed_and_finalises_the_case(): void
    {
        Storage::fake('public');
        $complaint = $this->complaint();
        $officer = $this->makeStaff('complaints_officer');
        $officer->forceFill(['designation' => 'Complaints Officer'])->save();

        $this->actingAs($officer)->withSession(['active_staff_role' => 'complaints_officer'])
            ->post(route('staff.research.reply', $complaint), [
                'subject' => 'Response to your complaint',
                'body' => 'We investigated your complaint and the broadcaster was cautioned.',
                'signature_data' => self::PNG,
                'save_signature' => '1',
                'finalise' => '1',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $communication = AppealCommunication::where('complaint_id', $complaint->id)->first();
        $this->assertNotNull($communication);
        $this->assertSame('Response to your complaint', $communication->subject);
        $this->assertSame('Complaints Officer', $communication->signature['designation'] ?? null);

        $complaint->refresh();
        $this->assertSame('resolved', $complaint->status);
        $this->assertNotNull($complaint->response_sent_at);
        $this->assertNotNull($officer->fresh()->signature_path);
    }

    public function test_complaint_form_can_be_downloaded_as_pdf(): void
    {
        $complaint = $this->complaint();
        $officer = $this->makeStaff('complaints_officer');

        $response = $this->actingAs($officer)->withSession(['active_staff_role' => 'complaints_officer'])
            ->get(route('staff.research.pdf', $complaint));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_opening_an_appeal_claims_it_and_it_can_be_downloaded(): void
    {
        $appeal = $this->appeal();
        $officer = $this->makeStaff('public_info_compliance');

        $this->actingAs($officer)->withSession(['active_staff_role' => 'public_info_compliance'])
            ->get(route('staff.appeals.show', $appeal))
            ->assertOk();

        $this->assertSame($officer->id, $appeal->fresh()->handled_by);

        $response = $this->actingAs($officer)->withSession(['active_staff_role' => 'public_info_compliance'])
            ->get(route('staff.appeals.pdf', $appeal));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_complaints_dashboard_and_appeal_page_render(): void
    {
        $complaint = $this->complaint();
        $appeal = $this->appeal();
        $complaintOfficer = $this->makeStaff('complaints_officer');
        $appealOfficer = $this->makeStaff('public_info_compliance');

        $this->actingAs($complaintOfficer)->withSession(['active_staff_role' => 'complaints_officer'])
            ->get(route('staff.research.dashboard'))
            ->assertOk()
            ->assertSee($complaint->reference());

        $this->actingAs($appealOfficer)->withSession(['active_staff_role' => 'public_info_compliance'])
            ->get(route('staff.appeals.show', $appeal))
            ->assertOk()
            ->assertSee($appeal->reference());
    }

    public function test_appeal_reply_accepts_attachment_and_signature(): void
    {
        Storage::fake('public');
        $appeal = $this->appeal();
        $officer = $this->makeStaff('public_info_compliance');
        $appeal->claimBy($officer);

        $this->actingAs($officer)->withSession(['active_staff_role' => 'public_info_compliance'])
            ->post(route('staff.appeals.communicate', $appeal), [
                'subject' => 'Decision on your FOIA appeal',
                'body' => 'The Commission directs the ministry to release the minutes.',
                'signature_data' => self::PNG,
                'finalise' => '1',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $communication = AppealCommunication::where('complaint_id', $appeal->id)->first();
        $this->assertNotNull($communication?->signature);
        $this->assertSame('response_sent', $appeal->fresh()->status);
        $this->assertNotNull($appeal->fresh()->response_sent_at);
    }
}
