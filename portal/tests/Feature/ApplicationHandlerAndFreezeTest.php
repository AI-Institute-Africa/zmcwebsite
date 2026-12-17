<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Services\ApplicationWorkflowService;
use App\Support\ApplicationHandler;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApplicationHandlerAndFreezeTest extends TestCase
{
    public function test_handler_resolves_assigned_and_last_action_and_never_dashes(): void
    {
        $applicant = $this->makeUser();
        $officer = $this->makeStaff('accreditation_officer');

        $unassigned = $this->makeApplication($applicant, ['status' => Application::SUBMITTED]);
        $this->assertSame('Unassigned', ApplicationHandler::name($unassigned));

        $assigned = $this->makeApplication($applicant, [
            'status' => Application::OFFICER_REVIEW,
            'assigned_officer_id' => $officer->id,
        ]);
        $this->assertSame($officer->name, ApplicationHandler::name($assigned));

        $lastAction = $this->makeApplication($applicant, [
            'status' => Application::FORWARDED_TO_REGISTRAR,
            'last_action_by' => $officer->id,
        ]);
        $this->assertSame($officer->name, ApplicationHandler::name($lastAction));
    }

    public function test_department_path_is_multi_level_and_tracks_the_workflow(): void
    {
        $applicant = $this->makeUser();

        $officerApp = $this->makeApplication($applicant, ['status' => Application::OFFICER_REVIEW, 'current_stage' => 'accreditation_officer']);
        $this->assertSame('Accreditation', ApplicationHandler::department($officerApp));
        $this->assertSame(2, ApplicationHandler::level($officerApp));
        $this->assertContains('Accreditation', ApplicationHandler::path($officerApp));
        $this->assertStringContainsString('level 2 of 6', ApplicationHandler::departmentSummary($officerApp));

        $accountsApp = $this->makeApplication($applicant, ['status' => Application::ACCOUNTS_REVIEW, 'current_stage' => 'accounts_verification']);
        $this->assertSame('Accounts & Payments', ApplicationHandler::department($accountsApp));
        $this->assertSame(4, ApplicationHandler::level($accountsApp));

        $returned = $this->makeApplication($applicant, ['status' => Application::CORRECTION_REQUESTED]);
        $this->assertSame('Applicant', ApplicationHandler::department($returned));
        $this->assertSame(1, ApplicationHandler::level($returned));
        $this->assertSame($applicant->name, ApplicationHandler::name($returned));
    }

    public function test_returning_to_applicant_freezes_the_loop_and_records_reason_and_status(): void
    {
        $applicant = $this->makeUser();
        $officer = $this->makeStaff('accreditation_officer');
        $application = $this->makeApplication($applicant, ['status' => Application::OFFICER_REVIEW]);

        $this->actingAs($officer);

        ApplicationWorkflowService::returnToApplicant($application, 'ID scan is unreadable');
        $application->refresh();

        $this->assertSame(Application::CORRECTION_REQUESTED, $application->status);
        $this->assertTrue($application->isHeldByApplicant());
        $this->assertSame($applicant->id, (int) $application->locked_by);
        $this->assertSame('ID scan is unreadable', $application->correction_notes);

        $this->assertDatabaseHas('application_comments', [
            'application_id' => $application->id,
            'visibility' => 'applicant',
            'comment_type' => 'correction_requested',
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $applicant->id,
            'notifiable_type' => $applicant::class,
        ]);
    }

    public function test_registrar_approval_sends_accreditation_straight_to_production(): void
    {
        $applicant = $this->makeUser();
        $registrar = $this->makeStaff('registrar');
        $application = $this->makeApplication($applicant, [
            'application_type' => 'accreditation',
            'status' => Application::REGISTRAR_REVIEW,
        ]);

        $this->actingAs($registrar);

        ApplicationWorkflowService::registrarApprove($application);
        $application->refresh();

        $this->assertSame(Application::PRODUCTION_QUEUE, $application->status, 'no second Accounts gate for accreditation');
    }

    public function test_media_house_registration_still_awaits_its_registration_fee(): void
    {
        $applicant = $this->makeOrg();
        $registrar = $this->makeStaff('registrar');
        $application = $this->makeApplication($applicant, [
            'application_type' => 'registration',
            'form_type' => 'AP1',
            'status' => Application::REGISTRAR_REVIEW,
        ]);

        $this->actingAs($registrar);

        ApplicationWorkflowService::registrarApprove($application);
        $application->refresh();

        $this->assertSame(Application::AWAITING_REG_FEE, $application->status);
    }

    public function test_staff_cannot_act_while_the_application_is_frozen(): void
    {
        $applicant = $this->makeUser();
        $officer = $this->makeStaff('accreditation_officer');
        $application = $this->makeApplication($applicant, [
            'status' => Application::CORRECTION_REQUESTED,
            'locked_by' => $applicant->id,
            'locked_at' => now(),
        ]);

        $this->actingAs($officer);

        $this->expectException(ValidationException::class);
        ApplicationWorkflowService::approveApplication($application);
    }
}
