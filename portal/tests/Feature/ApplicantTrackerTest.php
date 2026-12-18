<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Support\ApplicationStatus;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ApplicantTrackerTest extends TestCase
{
    public function test_stage_maps_statuses_to_the_applicant_steps(): void
    {
        $this->assertSame(-1, ApplicationStatus::stage(Application::DRAFT));
        $this->assertSame(-1, ApplicationStatus::stage(null));
        $this->assertSame(0, ApplicationStatus::stage(Application::SUBMITTED));
        $this->assertSame(1, ApplicationStatus::stage(Application::SUBMITTED_WITH_APP_FEE));
        $this->assertSame(1, ApplicationStatus::stage(Application::OFFICER_REVIEW));
        $this->assertSame(1, ApplicationStatus::stage(Application::CORRECTION_REQUESTED));
        $this->assertSame(2, ApplicationStatus::stage(Application::APPROVED_AWAITING_PAYMENT));
        $this->assertSame(2, ApplicationStatus::stage(Application::REGISTRAR_APPROVED));
        $this->assertSame(3, ApplicationStatus::stage(Application::PRODUCTION_QUEUE));
        $this->assertSame(4, ApplicationStatus::stage(Application::ISSUED));
    }

    public function test_applicant_can_edit_only_drafts_and_returned_applications(): void
    {
        $this->assertTrue(ApplicationStatus::applicantCanEdit(Application::DRAFT));
        $this->assertTrue(ApplicationStatus::applicantCanEdit(Application::CORRECTION_REQUESTED));
        $this->assertTrue(ApplicationStatus::applicantCanEdit(Application::OFFICER_REJECTED));
        $this->assertFalse(ApplicationStatus::applicantCanEdit(Application::OFFICER_REVIEW));
        $this->assertFalse(ApplicationStatus::applicantCanEdit(Application::ISSUED));
    }

    public function test_every_known_status_has_a_next_step_sentence(): void
    {
        foreach (Application::allStatuses() as $status) {
            $this->assertNotSame('', ApplicationStatus::nextStep($status), $status);
        }
    }

    public function test_tracker_marks_done_current_and_todo_steps(): void
    {
        $html = Blade::render('<x-applicant.status-tracker :status="$s" />', ['s' => Application::APPROVED_AWAITING_PAYMENT]);

        $this->assertSame(2, substr_count($html, 'is-done'));
        $this->assertSame(1, substr_count($html, 'is-current'));
        $this->assertSame(2, substr_count($html, 'is-todo'));
        $this->assertStringContainsString('aria-current="step"', $html);
        $this->assertStringContainsString('What happens next', $html);
    }

    public function test_tracker_flags_a_returned_application_for_attention(): void
    {
        $html = Blade::render('<x-applicant.status-tracker :status="$s" />', ['s' => Application::CORRECTION_REQUESTED]);

        $this->assertStringContainsString('is-alert', $html);
        $this->assertStringContainsString('needs your attention', $html);
    }

    public function test_tracker_shows_every_step_done_once_issued(): void
    {
        $html = Blade::render('<x-applicant.status-tracker :status="$s" />', ['s' => Application::ISSUED]);

        $this->assertSame(5, substr_count($html, 'is-done'));
        $this->assertSame(0, substr_count($html, 'is-todo'));
    }

    public function test_payment_history_partial_labels_status_and_gates_the_receipt_download(): void
    {
        $row = fn (array $o) => (object) array_merge([
            'id' => 1, 'receipt_number' => 'RCP-1', 'reference' => 'REF-1', 'paynow_reference' => null,
            'confirmed_at' => null, 'created_at' => now(), 'service_type' => null, 'application' => null,
            'payment_method' => 'ecocash', 'currency' => 'USD', 'amount' => 25, 'status' => 'pending',
        ], $o);

        $html = Blade::render(
            "@include('portal.partials.payment_history', ['payments' => \$p, 'refLabel' => 'Receipt / Reference', 'defaultService' => 'Application', 'emptyHint' => 'none'])",
            ['p' => collect([$row(['status' => 'confirmed', 'paynow_reference' => 'PN-9']), $row(['id' => 2, 'status' => 'rejected'])])]
        );

        $this->assertStringContainsString('Confirmed', $html);
        $this->assertStringContainsString('Returned for Correction', $html);
        $this->assertStringContainsString('EcoCash (PayNow)', $html);
        $this->assertSame(1, substr_count($html, 'Download receipt'));
        $this->assertStringContainsString('After payment is confirmed', $html);
    }

    public function test_payment_history_partial_shows_an_empty_state(): void
    {
        $html = Blade::render(
            "@include('portal.partials.payment_history', ['payments' => collect(), 'refLabel' => 'Ref', 'defaultService' => 'Application', 'emptyHint' => 'Pay to see records'])"
        );

        $this->assertStringContainsString('No payments yet', $html);
        $this->assertStringContainsString('Pay to see records', $html);
    }
}
