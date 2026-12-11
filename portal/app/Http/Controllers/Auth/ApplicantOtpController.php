<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * One-time-code step for public (applicant) accounts.
 *
 * - Verified accounts: an OTP is emailed after the password check.
 * - Unverified accounts (pending_verification): the user chooses to verify
 *   by email or phone OTP before any access is granted.
 *
 * Codes are stored hashed in users.otp_code and expire after 10 minutes.
 * Five wrong attempts invalidate the code.
 */
class ApplicantOtpController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const TTL_MINUTES = 10;

    /** Called from LoginController after a successful password check. */
    public static function begin(Request $request, User $user, bool $needsVerification): \Illuminate\Http\RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('applicant_otp_user_id', $user->id);
        $request->session()->put('applicant_otp_verifying', $needsVerification);

        if ($needsVerification) {
            return redirect()->route('applicant.otp.choose');
        }

        (new self())->issue($user, 'email');
        $request->session()->put('applicant_otp_channel', 'email');

        return redirect()->route('applicant.otp.show');
    }

    public function choose(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        return view('auth.otp-choose', [
            'maskedEmail' => $this->maskEmail($user->email),
            'maskedPhone' => $this->phoneFor($user) ? $this->maskPhone($this->phoneFor($user)) : null,
        ]);
    }

    public function send(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        $channel = $request->input('channel') === 'phone' ? 'phone' : 'email';
        if ($channel === 'phone' && !$this->phoneFor($user)) {
            return back()->withErrors(['channel' => 'No phone number is saved on this account. Please verify by email.']);
        }

        if (!$this->issue($user, $channel)) {
            return back()->withErrors(['channel' => 'We could not send the code. Please try the other option or try again shortly.']);
        }

        $request->session()->put('applicant_otp_channel', $channel);
        $request->session()->put('applicant_otp_attempts', 0);

        return redirect()->route('applicant.otp.show');
    }

    public function show(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user || !$request->session()->has('applicant_otp_channel')) {
            return redirect()->route('login');
        }

        $channel = $request->session()->get('applicant_otp_channel');
        $destination = $channel === 'phone'
            ? $this->maskPhone($this->phoneFor($user) ?? '')
            : $this->maskEmail($user->email);

        return view('auth.otp-verify', compact('channel', 'destination'));
    }

    public function verify(Request $request)
    {
        $request->validate(['otp' => ['required', 'digits:6']]);

        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->otp_code || !$user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp' => 'This code has expired. Please request a new one.']);
        }

        if (!hash_equals($user->otp_code, hash('sha256', $request->input('otp')))) {
            $attempts = (int) $request->session()->get('applicant_otp_attempts', 0) + 1;
            $request->session()->put('applicant_otp_attempts', $attempts);

            if ($attempts >= self::MAX_ATTEMPTS) {
                $user->update(['otp_code' => null, 'otp_expires_at' => null]);
                $request->session()->forget(['applicant_otp_user_id', 'applicant_otp_channel', 'applicant_otp_attempts', 'applicant_otp_verifying']);

                return redirect()->route('login')
                    ->withErrors(['email' => 'Too many incorrect codes. Please sign in again.']);
            }

            return back()->withErrors(['otp' => 'Incorrect code. Please try again.']);
        }

        $update = ['otp_code' => null, 'otp_expires_at' => null];

        if ($request->session()->get('applicant_otp_verifying')) {
            if ($request->session()->get('applicant_otp_channel') === 'phone') {
                $update['phone_verified_at'] = now();
            } else {
                $update['email_verified_at'] = now();
                $update['email_verification_token'] = null;
            }
            $update['account_status'] = 'active';
            $update['approved_at'] = $user->approved_at ?? now();
        }

        $user->update($update);

        $request->session()->forget(['applicant_otp_user_id', 'applicant_otp_channel', 'applicant_otp_attempts', 'applicant_otp_verifying']);

        $selectedPortal = $request->session()->get('public_selected_portal')
            ?: ($user->profile_data['portal'] ?? null)
            ?: $this->inferPortal($user);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('public_selected_portal', $selectedPortal);

        \App\Support\AuditTrail::log('login_applicant', $user, ['otp' => true]);
        \App\Support\LoginHistory::record($user, $request, true);

        return redirect()->route('home')
            ->withCookie(\App\Http\Middleware\TokenAuth::makeAuthCookie($user, 'applicant'));
    }

    public function resend(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        $channel = $request->session()->get('applicant_otp_channel', 'email');
        $this->issue($user, $channel);
        $request->session()->put('applicant_otp_attempts', 0);

        return back()->with('success', 'A new code has been sent.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('applicant_otp_user_id');

        return $id ? User::find($id) : null;
    }

    private function issue(User $user, string $channel): bool
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'otp_code' => hash('sha256', $otp),
            'otp_expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ])->save();

        $message = "Your ZMC Portal verification code is {$otp}. It expires in " . self::TTL_MINUTES . " minutes. Do not share it with anyone.";

        if ($channel === 'phone') {
            $phone = $this->phoneFor($user);
            $notifier = app(NotificationService::class);

            return $phone ? ($notifier->sendSMS($phone, $message) || $notifier->sendWhatsApp($phone, $message)) : false;
        }

        try {
            Mail::raw($message, function ($m) use ($user) {
                $m->to($user->email)->subject('ZMC Portal - Verification Code');
            });

            return true;
        } catch (\Throwable $e) {
            \Log::warning('Applicant OTP email failed: ' . $e->getMessage());

            return false;
        }
    }

    private function phoneFor(User $user): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $user->phone_number);
        $code = preg_replace('/\D+/', '', (string) $user->phone_country_code);

        if ($number === '' || $code === '') {
            return null;
        }

        return '+' . $code . ltrim($number, '0');
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return substr($local, 0, 2) . str_repeat('*', max(strlen($local) - 2, 2)) . '@' . $domain;
    }

    private function maskPhone(string $phone): string
    {
        return str_repeat('*', max(strlen($phone) - 3, 0)) . substr($phone, -3);
    }

    private function inferPortal(User $user): string
    {
        $accountType = strtolower((string) ($user->account_type ?? ''));
        if (in_array($accountType, ['mediahouse', 'media_house'], true)) {
            return 'media_house';
        }

        try {
            $hasMediaHouseApp = $user->applications()
                ->whereIn('application_type', ['ap4', 'media_house', 'mediahouse', 'media-house'])
                ->exists();
            if ($hasMediaHouseApp) {
                return 'media_house';
            }
        } catch (\Throwable $e) {
            // Fall back to journalist portal when inference is unavailable.
        }

        return 'journalist';
    }
}
