<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AccreditationRecord;
use App\Models\MediaHouseStaff;
use App\Notifications\StaffLinkNotification;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Individual (media practitioner) dashboard extras: soft-copy Digital ID,
 * My Accreditation and organisation link requests.
 */
class IndividualDashboardController extends Controller
{
    /** The practitioner's current (latest active) accreditation record, if any. */
    public static function currentRecord(User $user): ?AccreditationRecord
    {
        return AccreditationRecord::where('holder_user_id', $user->id)
            ->where('status', 'active')
            ->latest('issued_at')
            ->latest('id')
            ->first();
    }

    public function digitalId()
    {
        $user = Auth::user();
        abort_unless($user, 403);

        return self::renderDigitalId($user);
    }

    /** Pending organisation link requests awaiting this practitioner's consent. */
    public static function pendingOrgLinks(User $user)
    {
        return MediaHouseStaff::with('mediaHouse')
            ->where('journalist_user_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->get();
    }

    public function respondOrgLink(Request $request, MediaHouseStaff $staff)
    {
        $user = Auth::user();
        abort_unless($user && (int) $staff->journalist_user_id === (int) $user->id, 403);

        $data = $request->validate(['decision' => ['required', 'in:accept,decline']]);

        if ($staff->status !== 'pending') {
            return back()->with('error', 'This request has already been answered.');
        }

        $accept = $data['decision'] === 'accept';
        $staff->update(['status' => $accept ? 'active' : 'declined']);

        \App\Support\AuditTrail::log($accept ? 'media_house_staff_link_accepted' : 'media_house_staff_link_declined', $staff, [
            'media_house_id' => $staff->media_house_user_id,
        ]);

        try {
            $staff->mediaHouse?->notify(new StaffLinkNotification($accept ? 'accepted' : 'declined', $staff->mediaHouse->name ?: 'Organisation', $user->name, route('mediahouse.staff.index')));
        } catch (\Throwable $e) {
            \Log::warning('Staff link response notification failed: ' . $e->getMessage());
        }

        return back()->with('success', $accept ? 'You accepted the link request.' : 'You declined the link request.');
    }

    /** Render a practitioner's Digital ID (own, or an organisation's active staff member). */
    public static function renderDigitalId(User $user, array $extra = [])
    {
        $record = self::currentRecord($user);
        $card = $record ? \App\Support\PractitionerCard::viewData($record) : null;

        return view('portal.accreditation.digital-id', array_merge(
            ['record' => $record, 'card' => $card],
            ['backUrl' => route('accreditation.home'), 'renewUrl' => route('accreditation.renewals.index'), 'forOrganisation' => false],
            $extra
        ));
    }

    /** Dedicated view of the practitioner's accreditation, renewal state and history. */
    public function myAccreditation()
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $record = self::currentRecord($user)
            ?? AccreditationRecord::where('holder_user_id', $user->id)->latest('id')->first();

        $renewal = $record ? app(\App\Services\RenewalDraftService::class)->existingRenewal($record) : null;

        $applications = \App\Models\Application::where('applicant_user_id', $user->id)
            ->where('application_type', 'accreditation')
            ->latest('id')
            ->limit(10)
            ->get();

        $organisations = MediaHouseStaff::with('mediaHouse')
            ->where('journalist_user_id', $user->id)
            ->where('status', 'active')
            ->get();

        $daysLeft = ($record && $record->expires_at)
            ? (int) now()->startOfDay()->diffInDays($record->expires_at->startOfDay(), false)
            : null;

        return view('portal.accreditation.my-accreditation', compact('record', 'renewal', 'applications', 'organisations', 'daysLeft'));
    }
}
