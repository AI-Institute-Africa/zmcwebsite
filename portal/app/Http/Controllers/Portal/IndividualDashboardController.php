<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AccreditationRecord;
use App\Models\Complaint;
use App\Models\Event;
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

            if ($record->photo_path && Storage::disk('public')->exists($record->photo_path)) {
                $photoUrl = Storage::disk('public')->url($record->photo_path);
            }

            $expired = $record->expires_at && $record->expires_at->isPast();
        }

        return view('portal.accreditation.digital-id', compact('record', 'qr', 'verifyUrl', 'photoUrl', 'expired'));
    }

    public function complaints()
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $complaints = self::complaintsFor($user);

        return view('portal.accreditation.complaints', compact('complaints'));
    }
}
