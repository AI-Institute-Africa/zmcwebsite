<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AccreditationRecord;
use App\Models\Complaint;
use App\Models\Event;
use App\Models\MediaHouseStaff;
use App\Notifications\StaffLinkNotification;
use Illuminate\Http\Request;
use App\Models\User;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Individual (media practitioner) dashboard extras: soft-copy Digital ID,
 * linked complaints, and event / workshop recommendations.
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

    /** Complaints lodged with the account's email address (complaints are keyed by email, not user id). */
    public static function complaintsFor(User $user)
    {
        return Complaint::where('type', 'complaint')
            ->whereRaw('LOWER(email) = ?', [strtolower((string) $user->email)])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Upcoming events, ranked by relevance to the practitioner's medium,
     * designation and organisation; workshops / trainings are flagged.
     */
    public static function recommendedEvents(User $user, int $limit = 4)
    {
        $record = self::currentRecord($user);
        $profile = (array) ($user->profile_data ?? []);

        $terms = collect([
            $record?->medium,
            $record?->designation,
            $record?->category,
            $profile['designation'] ?? null,
            $profile['medium_type'] ?? null,
        ])->filter()->map(fn ($t) => strtolower((string) $t))->unique()->values();

        $events = Event::where('is_published', true)
            ->whereIn('target_portal', ['journalist', 'both'])
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '>=', now()->startOfDay());
            })
            ->orderBy('starts_at')
            ->limit(30)
            ->get();

        return $events->map(function (Event $e) use ($terms) {
            $haystack = strtolower($e->title . ' ' . $e->description);
            $score = 0;
            foreach ($terms as $t) {
                if ($t !== '' && str_contains($haystack, $t)) {
                    $score += 2;
                }
            }
            $e->is_workshop = (bool) preg_match('/workshop|training|seminar|capacity|course/', $haystack);
            if ($e->is_workshop) {
                $score += 1;
            }
            $e->match_score = $score;

            return $e;
        })->sortByDesc('match_score')->values()->take($limit);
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

        $qr = null;
        $verifyUrl = null;
        $photoUrl = null;
        $expired = false;

        if ($record) {
            $verifyUrl = rtrim((string) config('app.website_url'), '/')
                . '/verify-accreditation?number=' . rawurlencode((string) $record->accreditation_number);

            $png = (new PngWriter())->write(new QrCode(
                data: $verifyUrl,
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 260,
                margin: 4,
            ))->getString();
            $qr = 'data:image/png;base64,' . base64_encode($png);

            // Embedded rather than linked: the photo sits in a private upload folder
            // (see PrivateStorageController) and this page is also shown to the
            // holder's organisation, which does not own the file.
            if ($record->photo_path && Storage::disk('public')->exists($record->photo_path)) {
                $disk = Storage::disk('public');
                $mime = $disk->mimeType($record->photo_path) ?: 'image/jpeg';
                if (str_starts_with($mime, 'image/') && $disk->size($record->photo_path) <= 8 * 1024 * 1024) {
                    $photoUrl = 'data:' . $mime . ';base64,' . base64_encode($disk->get($record->photo_path));
                }
            }

            $expired = $record->expires_at && $record->expires_at->isPast();
        }

        return view('portal.accreditation.digital-id', array_merge(
            compact('record', 'qr', 'verifyUrl', 'photoUrl', 'expired'),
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

    public function complaints()
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $complaints = self::complaintsFor($user);

        return view('portal.accreditation.complaints', compact('complaints'));
    }
}
