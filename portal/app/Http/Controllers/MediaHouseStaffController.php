<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Portal\IndividualDashboardController;
use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\MediaHouseStaff;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\StaffLeftOrganisationNotification;
use App\Notifications\StaffLinkNotification;
use App\Services\AccreditationFeeService;
use App\Services\RenewalDraftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class MediaHouseStaffController extends Controller
{
    private const LEFT_REASONS = ['resigned', 'dismissed', 'contract_ended', 'retired', 'other'];

    public function index()
    {
        $user = Auth::user();
        // Typically media house portals use specific roles or account types
        abort_unless($user, 403);

        $all = MediaHouseStaff::with('journalist')
            ->where('media_house_user_id', $user->id)
            ->get();

        // Latest accreditation record per practitioner, so the organisation can see who is accredited.
        $records = AccreditationRecord::whereIn('holder_user_id', $all->pluck('journalist_user_id'))
            ->orderBy('id')
            ->get()
            ->keyBy('holder_user_id'); // later (newer) rows overwrite earlier ones

        // Active and pending (awaiting the practitioner's consent) links.
        $staff = $all->where('status', '!=', 'left')->whereNotIn('status', ['declined'])->values();
        $formerStaff = $all->where('status', 'left')->values();
        $leftReasons = self::LEFT_REASONS;

        $payments = Payment::where('payer_user_id', $user->id)
            ->where('media_house_id', $user->id)
            ->with('application')
            ->latest()
            ->limit(10)
            ->get();

        return view('portal.mediahouse.staff.index', compact('staff', 'formerStaff', 'records', 'leftReasons', 'payments'));
    }

    /**
     * Link a practitioner. The link is created as "pending" and only becomes
     * active (so the organisation can see the Digital ID and pay renewals) once
     * the practitioner accepts it.
     */
    public function link(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['nullable', 'string', 'max:100'],
        ]);

        $journalist = User::where('email', $data['email'])->first();

        if ((int) $journalist->id === (int) $user->id) {
            return back()->with('error', 'You cannot link your own account.');
        }

        $existing = MediaHouseStaff::where('media_house_user_id', $user->id)
            ->where('journalist_user_id', $journalist->id)
            ->first();

        if ($existing && in_array($existing->status, ['active', 'pending'], true)) {
            return back()->with('error', $existing->status === 'pending'
                ? 'A link request is already waiting for this practitioner to respond.'
                : 'Media practitioner already linked to your media house.');
        }

        $attributes = [
            'status' => 'pending',
            'role' => $data['role'] ?? $existing?->role,
            'left_on' => null,
            'left_reason' => null,
            'left_note' => null,
            'left_reported_at' => null,
            'left_reported_by' => null,
        ];

        $link = $existing
            ? tap($existing)->update($attributes)
            : MediaHouseStaff::create($attributes + [
                'media_house_user_id' => $user->id,
                'journalist_user_id' => $journalist->id,
            ]);

        try {
            $journalist->notify(new StaffLinkNotification('request', $user->name ?: 'A media house', $journalist->name, route('accreditation.home')));
        } catch (\Throwable $e) {
            \Log::warning('Staff link request notification failed: ' . $e->getMessage());
        }

        \App\Support\AuditTrail::log('media_house_staff_link_requested', $link, ['practitioner_id' => $journalist->id]);

        return back()->with('success', 'Link request sent. The practitioner must accept it before you can view their Digital ID or pay for their renewals.');
    }

    /** Active link owned by the signed-in organisation, or 403/404. */
    private function activeOwnedLink(MediaHouseStaff $staff): MediaHouseStaff
    {
        $user = Auth::user();
        abort_unless($user && (int) $staff->media_house_user_id === (int) $user->id, 403);
        abort_unless($staff->status === 'active', 403, 'This practitioner has not accepted your link request.');

        return $staff;
    }

    /** Organisation view of a linked practitioner's Digital ID. */
    public function digitalId(MediaHouseStaff $staff)
    {
        $staff = $this->activeOwnedLink($staff);

        return IndividualDashboardController::renderDigitalId($staff->journalist, [
            'backUrl' => route('mediahouse.staff.index'),
            'renewUrl' => route('mediahouse.staff.index'),
            'forOrganisation' => true,
        ]);
    }

    /**
     * Start (or resume) a renewal for a linked practitioner and take the organisation to the payment page.
     * The renewal is recorded against the practitioner, with the organisation as payer.
     */
    public function startRenewal(MediaHouseStaff $staff)
    {
        $staff = $this->activeOwnedLink($staff);
        $user = Auth::user();

        $record = IndividualDashboardController::currentRecord($staff->journalist)
            ?? AccreditationRecord::where('holder_user_id', $staff->journalist_user_id)->latest('id')->first();

        if (!$record) {
            return back()->with('error', 'This practitioner has no accreditation record to renew.');
        }

        $drafts = app(RenewalDraftService::class);
        $application = $drafts->existingRenewal($record);

        if ($application && !$application->is_draft && $application->payment_status === 'paid') {
            return back()->with('error', 'A renewal for this accreditation has already been paid and is being processed.');
        }

        if (!$application) {
            $application = $drafts->ensureDraft($record, false);
        }

        if (!$application) {
            return back()->with('error', 'Could not start the renewal for this practitioner.');
        }

        $formData = (array) ($application->form_data ?? []);
        $formData['paid_by_media_house_user_id'] = $user->id;
        $formData['submitted_by_media_house'] = true;
        $formData['declaration_by_media_house'] = true;
        unset($formData['auto_renewal_draft']);

        $application->form_data = $formData;

        if ($application->is_draft) {
            // Submit it so it can be paid and verified like any other AP5 renewal.
            $application->reference = 'AP5-' . now()->format('Y') . '-' . Str::upper(Str::random(6));
            $application->journalist_scope = $drafts->scopeFor($record);
            $application->is_draft = false;
            $application->status = Application::SUBMITTED;
            $application->current_stage = Application::ACCOUNTS_REVIEW;
            $application->submitted_at = now();
        }

        $application->save();

        \App\Support\AuditTrail::log('media_house_staff_renewal_started', $application, ['practitioner_id' => $staff->journalist_user_id]);

        return redirect()->route('mediahouse.staff.renewals.pay', $application);
    }

    public function payRenewal(Application $application)
    {
        $user = Auth::user();
        abort_unless($user && (int) data_get($application->form_data, 'paid_by_media_house_user_id') === (int) $user->id, 403);

        $link = MediaHouseStaff::where('media_house_user_id', $user->id)
            ->where('journalist_user_id', $application->applicant_user_id)
            ->where('status', 'active')
            ->first();
        abort_unless($link, 403);

        $practitioner = $link->journalist;
        $fee = app(AccreditationFeeService::class)->forApplication($application);
        $alreadyPaid = $application->payment_status === 'paid';

        return view('portal.mediahouse.staff.pay-renewal', compact('application', 'practitioner', 'fee', 'alreadyPaid'));
    }

    /**
     * Report that a practitioner has left the organisation. Keeps the history,
     * flags the practitioner's accreditation record(s) and notifies ZMC and the practitioner.
     */
    public function markLeft(Request $request, MediaHouseStaff $staff)
    {
        $user = Auth::user();
        abort_unless($user && $staff->media_house_user_id === $user->id, 403);

        if ($staff->status === 'left') {
            return back()->with('error', 'This practitioner is already marked as having left.');
        }

        if ($staff->status !== 'active') {
            return back()->with('error', 'Only accepted staff links can be reported as left. Use the unlink button to cancel a pending request.');
        }

        $data = $request->validate([
            'left_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:2000-01-01'],
            'left_reason' => ['required', 'in:' . implode(',', self::LEFT_REASONS)],
            'left_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $staff->update([
            'status' => 'left',
            'left_on' => $data['left_on'],
            'left_reason' => $data['left_reason'],
            'left_note' => $data['left_note'] ?? null,
            'left_reported_at' => now(),
            'left_reported_by' => $user->id,
        ]);

        $practitioner = $staff->journalist;
        $organisation = $user->name ?: 'A media house';

        // Flag the accreditation record(s) so officers see the organisation reports the person left.
        AccreditationRecord::where('holder_user_id', $staff->journalist_user_id)->get()->each(function ($record) use ($user, $data) {
            $meta = (array) ($record->meta ?? []);
            $meta['employer_left'] = [
                'media_house_user_id' => $user->id,
                'left_on' => $data['left_on'],
                'reason' => $data['left_reason'],
                'reported_at' => now()->toIso8601String(),
            ];
            $record->update(['meta' => $meta]);
        });

        \App\Support\AuditTrail::log('media_house_staff_left', $staff, [
            'practitioner_id' => $staff->journalist_user_id,
            'left_on' => $data['left_on'],
            'reason' => $data['left_reason'],
        ]);

        try {
            $officers = User::role('accreditation_officer')->get();
            if ($officers->isNotEmpty()) {
                Notification::send($officers, new StaffLeftOrganisationNotification($staff, $organisation, $practitioner->name, 'zmc'));
            }
            if ($practitioner) {
                $practitioner->notify(new StaffLeftOrganisationNotification($staff, $organisation, $practitioner->name, 'practitioner'));
            }
        } catch (\Throwable $e) {
            \Log::warning('Staff-left notification failed: ' . $e->getMessage());
        }

        return back()->with('success', $practitioner->name . ' was marked as having left. ZMC and the practitioner have been notified.');
    }

    public function unlink(MediaHouseStaff $staff)
    {
        $user = Auth::user();
        abort_unless($user && $staff->media_house_user_id === $user->id, 403);

        $staff->delete();

        return back()->with('success', 'Media practitioner unlinked successfully.');
    }
}
