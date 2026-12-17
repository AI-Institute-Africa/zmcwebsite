<?php

namespace Tests\Feature;

use App\Http\Controllers\Portal\PaynowController;
use App\Models\Application;
use App\Models\Payment;
use Tests\TestCase;

class PaynowAutoApprovalTest extends TestCase
{
    private function resolvePaynowStatus(Application $application): array
    {
        $controller = app(PaynowController::class);
        $method = new \ReflectionMethod($controller, 'resolvePaymentConfirmedStatus');
        $method->setAccessible(true);

        return $method->invoke($controller, $application);
    }

    public function test_a_verified_registration_fee_auto_forwards_to_production(): void
    {
        $application = $this->makeApplication($this->makeOrg(), [
            'application_type' => 'registration',
            'status' => Application::AWAITING_REG_FEE,
            'registrar_reviewed_at' => now(),
        ]);

        $result = $this->resolvePaynowStatus($application);

        $this->assertSame(Application::PRODUCTION_QUEUE, $result['status'] ?? null);
    }

    public function test_a_verified_initial_fee_goes_to_the_officer_pool_not_production(): void
    {
        $application = $this->makeApplication($this->makeUser(), [
            'status' => Application::AWAITING_ACCOUNTS_VERIFICATION,
            'approved_at' => null,
        ]);

        $result = $this->resolvePaynowStatus($application);

        $this->assertSame(Application::SUBMITTED, $result['status'] ?? null);
    }

    public function test_accounts_can_reverse_an_auto_approved_payment_and_it_returns_to_their_queue(): void
    {
        $applicant = $this->makeUser();
        $accounts = $this->makeStaff('accounts_payments');
        $application = $this->makeApplication($applicant, ['status' => Application::PRODUCTION_QUEUE]);

        $payment = Payment::create([
            'application_id' => $application->id,
            'payer_user_id' => $applicant->id,
            'method' => 'paynow',
            'payment_method' => 'paynow',
            'source' => 'gateway',
            'amount' => 20,
            'currency' => 'USD',
            'reference' => 'PAYNOW-TEST-' . uniqid(),
            'status' => 'paid',
            'confirmed_at' => now(),
        ]);

        $this->actingAs($accounts)->withSession(['active_staff_role' => 'accounts_payments']);

        $this->post(route('staff.accounts.payments.reverse', $payment), [
            'reason' => 'PayNow amount did not match the category fee',
        ])->assertRedirect();

        $this->assertSame('reversed', $payment->fresh()->status);
        $this->assertSame(Application::ACCOUNTS_REVIEW, $application->fresh()->status);
    }
}
