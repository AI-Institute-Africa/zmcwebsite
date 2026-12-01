<?php

namespace App\Http\Controllers;

use App\Models\AccreditationRecord;
use App\Models\MediaHouseStaff;
use App\Models\User;
use App\Notifications\StaffLeftOrganisationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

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

        $staff = $all->where('status', '!=', 'left')->values();
        $formerStaff = $all->where('status', 'left')->values();
        $leftReasons = self::LEFT_REASONS;

        return view('portal.mediahouse.staff.index', compact('staff', 'formerStaff', 'records', 'leftReasons'));
    }

    public function link(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['nullable', 'string', 'max:100'],
        ]);

        $journalist = User::where('email', $data['email'])->first();

        $existing = MediaHouseStaff::where('media_house_user_id', $user->id)
            ->where('journalist_user_id', $journalist->id)
            ->first();

        if ($existing && $existing->status !== 'left') {
            return back()->with('error', 'Media practitioner already linked to your media house.');
        }

        if ($existing) {
            // Re-hiring someone previously reported as having left.
            $existing->update([
                'status' => 'active',
                'role' => $data['role'] ?? $existing->role,
                'left_on' => null,
                'left_reason' => null,
                'left_note' => null,
                'left_reported_at' => null,
                'left_reported_by' => null,
            ]);

            return back()->with('success', 'Media practitioner re-linked to your media house.');
        }

        MediaHouseStaff::create([
            'media_house_user_id' => $user->id,
            'journalist_user_id' => $journalist->id,
            'role' => $data['role'],
            'status' => 'active',
        ]);

        return back()->with('success', 'Media practitioner linked successfully.');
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
        AccreditationRecord::where('holder_user_id', $staff->journalist_user_id)->get()->each(function ($record) use ($staff, $user, $data) {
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
