<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthOtpTest extends TestCase
{
    public function test_applicant_login_requires_a_one_time_code(): void
    {
        $user = $this->makeUser(['email' => 'otp1@test.dev']);

        $this->post('/login', ['email' => 'otp1@test.dev', 'password' => 'Password123!'])
            ->assertRedirect(route('applicant.otp.show'))
            ->assertSessionHas('applicant_otp_user_id', $user->id);

        $this->assertGuest();
        $user->refresh();
        $this->assertNotNull($user->otp_code, 'an OTP is stored (hashed) after the password step');
        $this->assertSame(64, strlen($user->otp_code), 'stored as a sha256 hash, not plain text');
    }

    public function test_correct_code_signs_the_applicant_in(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['otp_code' => hash('sha256', '123456'), 'otp_expires_at' => now()->addMinutes(5)])->save();

        $this->withSession(['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email', 'applicant_otp_attempts' => 0])
            ->post('/verify-otp', ['otp' => '123456'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->otp_code, 'code is single use');
    }

    public function test_wrong_code_is_rejected_and_five_failures_lock_the_code(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['otp_code' => hash('sha256', '123456'), 'otp_expires_at' => now()->addMinutes(5)])->save();

        $this->withSession(['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email', 'applicant_otp_attempts' => 1])
            ->post('/verify-otp', ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertGuest();

        $this->withSession(['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email', 'applicant_otp_attempts' => 4])
            ->post('/verify-otp', ['otp' => '000000'])
            ->assertRedirect(route('login'));
        $this->assertNull($user->fresh()->otp_code, 'the code is wiped after too many attempts');
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['otp_code' => hash('sha256', '123456'), 'otp_expires_at' => now()->subMinute()])->save();

        $this->withSession(['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email'])
            ->post('/verify-otp', ['otp' => '123456'])
            ->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_unverified_account_is_asked_to_verify_by_email_or_phone(): void
    {
        $this->makeUser(['email' => 'pending@test.dev', 'account_status' => 'pending_verification', 'phone_country_code' => '+263', 'phone_number' => '771234567']);

        $this->post('/login', ['email' => 'pending@test.dev', 'password' => 'Password123!'])
            ->assertRedirect(route('applicant.otp.choose'));
        $this->assertGuest();
    }

    public function test_verifying_an_unverified_account_activates_it(): void
    {
        $user = $this->makeUser(['account_status' => 'pending_verification']);
        $user->forceFill(['otp_code' => hash('sha256', '654321'), 'otp_expires_at' => now()->addMinutes(5)])->save();

        $this->withSession(['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email', 'applicant_otp_verifying' => true])
            ->post('/verify-otp', ['otp' => '654321'])
            ->assertRedirect(route('home'));

        $fresh = $user->fresh();
        $this->assertSame('active', $fresh->account_status);
        $this->assertNotNull($fresh->email_verified_at);
    }

    public function test_staff_login_no_longer_bypasses_the_otp(): void
    {
        $staff = $this->makeStaff('accreditation_officer');

        $this->post('/staff/login', ['email' => $staff->email, 'password' => 'Password123!'])
            ->assertRedirect();

        $this->assertGuest();
        $staff->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $staff->otp_code);

        // Completing the OTP step signs them in.
        $this->withSession(['otp_user_id' => $staff->id, 'otp_staff_roles' => ['accreditation_officer']])
            ->post('/staff/otp', ['otp' => $staff->otp_code])
            ->assertRedirect();
        $this->assertAuthenticatedAs($staff);
    }

    public function test_registration_requires_policy_consent_and_records_it(): void
    {
        $payload = [
            'email' => 'new-reg@test.dev', 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'phone_country_code' => '+263', 'phone_number' => '771234567', 'first_name' => 'Rudo', 'last_name' => 'Chikafu',
        ];

        $this->withSession(['public_selected_portal' => 'journalist'])
            ->post('/signup', $payload)
            ->assertSessionHasErrors('accept_policies');
        $this->assertDatabaseMissing('users', ['email' => 'new-reg@test.dev']);

        $this->withSession(['public_selected_portal' => 'journalist'])
            ->post('/signup', $payload + ['accept_policies' => '1'])
            ->assertRedirect(route('verification.notice'));

        $this->assertNotNull(\App\Models\User::where('email', 'new-reg@test.dev')->value('policies_accepted_at'));
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
