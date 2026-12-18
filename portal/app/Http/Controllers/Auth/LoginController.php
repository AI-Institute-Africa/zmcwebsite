<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * IMPORTANT:
     * Public auth must always land on /home,
     * because /home decides portal routing using session('public_selected_portal').
     */
    protected $redirectTo = '/home';

    /**
     * Preserve the chosen portal (set on the public landing page) across
     * Laravel's session regeneration during login.
     */
    protected function sendLoginResponse(Request $request)
    {
        $portal = $request->session()->get('public_selected_portal');

        $request->session()->regenerate();

        if ($portal) {
            $request->session()->put('public_selected_portal', $portal);
        }

        $this->clearLoginAttempts($request);

        $user = $this->guard()->user();

        if ($response = $this->authenticated($request, $user)) {
            return $response;
        }

        $authCookie = \App\Http\Middleware\TokenAuth::makeAuthCookie($user, 'applicant');

        $response = $request->wantsJson()
            ? response()->json([], 204)
            : redirect()->intended($this->redirectPath());

        return $response->withCookie($authCookie);
    }

    /**
     * Log failed login attempts for Super Admin visibility.
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        \App\Support\AuditTrail::log('login_failed', null, [
            'portal' => 'public',
            'email' => (string)($request->input('email') ?? ''),
        ]);

        \App\Support\LoginHistory::record(null, $request, false, 'Invalid credentials');

        throw ValidationException::withMessages([
            $this->username() => [trans('auth.failed')],
        ]);
    }

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function showLoginForm()
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([
            'super_admin','accreditation_officer','accounts_payments','registrar','production','it_admin','auditor','director','oversight'
        ])) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Staff accounts cannot access public applicant portals. Please sign in as an applicant.'])->withCookie(\App\Http\Middleware\TokenAuth::forgetAuthCookie());
        }
        return view('auth.login');
    }

    /**
     * After successful login:
     * Always send PUBLIC users to /home.
     * (Staff uses /staff/login, NOT this controller.)
     */
    protected function authenticated(Request $request, $user)
    {
        if (($user->account_status ?? 'active') === 'pending_verification') {
            // Unverified: prompt to verify by email or phone OTP before any access.
            return ApplicantOtpController::begin($request, $user, true);
        }

        if (($user->account_status ?? 'active') !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Account is not active. Please contact the system administrator.']);
        }

        $isStaffRole = method_exists($user, 'hasAnyRole') && $user->hasAnyRole([
            'super_admin','accreditation_officer','accounts_payments','registrar','production','it_admin','auditor','director','oversight',
            'pr_officer','complaints_officer','public_info_compliance','registration_compliance_officer','research_training','admin'
        ]);

        if ($isStaffRole || ($user->account_type ?? null) === 'staff') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'These credentials are for staff accounts. Please use a public applicant account to access this portal.'])
                ->withCookie(\App\Http\Middleware\TokenAuth::forgetAuthCookie());
        }

        // Password OK. A one-time code is only needed while an account is
        // being verified; once verified, the password alone signs the user in.
        \App\Support\AuditTrail::log('login_applicant', $user, ['otp' => false]);
        \App\Support\LoginHistory::record($user, $request, true);

        return null;
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withCookie(\App\Http\Middleware\TokenAuth::forgetAuthCookie());
    }
}
