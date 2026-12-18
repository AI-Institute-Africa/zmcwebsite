<?php

namespace Tests\Feature;

use App\Http\Controllers\Portal\IndividualDashboardController;
use App\Http\Controllers\Staff\ProductionController;
use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\DesignStudioTemplate;
use App\Models\Region;
use App\Services\ApplicationWorkflowService;
use App\Services\PaymentWorkflowService;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Walks one accreditation application through the whole pipeline:
 * payment -> officer -> registrar -> production -> print -> issue.
 */
class EndToEndApplicationFlowTest extends TestCase
{
    public function test_accreditation_application_flows_from_payment_to_issued_card(): void
    {
        $applicant = $this->makeUser();
        $accounts = $this->makeStaff('accounts_payments');
        $officer = $this->makeStaff('accreditation_officer');
        $registrar = $this->makeStaff('registrar');
        $production = $this->makeStaff('production');

        $region = Region::create(['name' => 'Harare', 'code' => 'harare', 'is_active' => true]);
        $production->assignedRegions()->attach($region->id);

        $application = $this->makeApplication($applicant, [
            'application_type' => 'accreditation',
            'status' => Application::AWAITING_ACCOUNTS_VERIFICATION,
            'current_stage' => 'accounts_verification',
            'submitted_at' => now(),
            'form_data' => [
                'first_name' => 'Tendai',
                'surname' => 'Moyo',
                'national_reg_no' => '63-1234567X50',
                'designation' => 'Reporter',
                'employer_name' => 'Daily News',
            ],
        ]);

        // 1. Accounts verifies the initial payment -> officer pool.
        $this->actingAs($accounts)->withSession(['active_staff_role' => 'accounts_payments']);
        PaymentWorkflowService::verifyPayment($application);
        $this->assertSame(Application::SUBMITTED_WITH_APP_FEE, $application->fresh()->status, 'after accounts verification');

        // 2. Officer approves -> Registrar.
        $this->actingAs($officer)->withSession(['active_staff_role' => 'accreditation_officer']);
        ApplicationWorkflowService::approveApplication($application, [
            'notes' => 'Documents look complete.',
            'category_code' => 'JE',
        ]);
        $this->assertSame(Application::FORWARDED_TO_REGISTRAR, $application->fresh()->status, 'after officer approval');

        // 3. Registrar approves -> Production (no second Accounts gate).
        $this->actingAs($registrar)->withSession(['active_staff_role' => 'registrar']);
        ApplicationWorkflowService::registrarApprove($application);
        $this->assertSame(Application::PRODUCTION_QUEUE, $application->fresh()->status, 'after registrar approval');

        // 4. Production generates the card.
        $this->actingAs($production)->withSession(['active_staff_role' => 'production']);

        $template = DesignStudioTemplate::create([
            'name' => 'Test Accreditation Card',
            'type' => DesignStudioTemplate::TYPE_CARD,
            'template_for' => 'accreditation_local',
            'year' => (string) now()->year,
            'status' => DesignStudioTemplate::STATUS_APPROVED,
            'created_by' => $production->id,
            'approved_by' => $production->id,
            'approved_at' => now(),
            'layout_config' => [],
        ]);

        $request = Request::create('/staff/production/' . $application->id . '/generate-card', 'POST', [
            'template_id' => $template->id,
        ]);

        app(ProductionController::class)->generateCard($request, $application);
        $application->refresh();

        $this->assertSame(Application::CARD_GENERATED, $application->status, 'after card generation');
        $this->assertDatabaseHas('accreditation_records', [
            'application_id' => $application->id,
            'status' => 'active',
        ]);

        // 5. Print.
        app(ProductionController::class)->printSingle($request, $application);
        $this->assertSame(Application::PRINTED, $application->fresh()->status, 'after printing');

        // 6. Issue / handover.
        app(ProductionController::class)->markIssued($request, $application);
        $this->assertSame(Application::ISSUED, $application->fresh()->status, 'after handover');

        // 7. Digital ID source record is live for the applicant.
        $record = AccreditationRecord::where('application_id', $application->id)->first();
        $this->assertNotNull($record);
        $this->assertSame($record->id, IndividualDashboardController::currentRecord($applicant)?->id);
    }
}
