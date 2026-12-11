<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Serves applicant uploads that live on the public disk but must not be public:
 * application documents, payment proofs and waivers, appeal and complaint
 * attachments, walk-in intake photos and draft uploads.
 *
 * The web server sends /storage/<one of PRIVATE_DIRS>/... here instead of
 * serving the file itself (see tools/caddy-private-storage.md). Existing links
 * of the form asset('storage/...') keep working for people allowed to see the
 * file; everyone else gets a 404, so the response does not reveal whether a
 * file exists.
 */
class PrivateStorageController extends Controller
{
    /** Top-level folders under storage/app/public that hold private files. */
    public const PRIVATE_DIRS = [
        'documents',
        'payment_proofs',
        'renewal_payment_proofs',
        'appeals',
        'complaints',
        'intake-photos',
        'temp',
        'tmp-fileinfo-test',
    ];

    public const STAFF_ROLES = [
        'super_admin', 'accreditation_officer', 'registration_compliance_officer', 'accounts_payments', 'registrar',
        'production', 'it_admin', 'auditor', 'director', 'oversight',
        'pr_officer', 'complaints_officer', 'public_info_compliance',
    ];

    public static function routePattern(): string
    {
        return '(' . implode('|', array_map(fn ($d) => preg_quote($d, '/'), self::PRIVATE_DIRS)) . ')/.+';
    }

    public function show(Request $request, string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404);
        }

        $user = Auth::user();
        if (!$user || !$this->mayView($user, $path)) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function mayView($user, string $path): bool
    {
        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES)) {
            return true;
        }

        return $this->ownsFile((int) $user->id, $path);
    }

    /**
     * An applicant may open a file only when it is recorded against an
     * application, payment or renewal that belongs to them.
     */
    private function ownsFile(int $userId, string $path): bool
    {
        $segments = explode('/', $path);

        // documents/{applicationId}/...  and  temp/drafts/{applicationId}/...
        $applicationId = null;
        if ($segments[0] === 'documents' && isset($segments[1]) && ctype_digit($segments[1])) {
            $applicationId = (int) $segments[1];
        } elseif ($segments[0] === 'temp' && ($segments[1] ?? '') === 'drafts' && isset($segments[2]) && ctype_digit($segments[2])) {
            $applicationId = (int) $segments[2];
        }
        if ($applicationId !== null
            && DB::table('applications')->where('id', $applicationId)->where('applicant_user_id', $userId)->exists()) {
            return true;
        }

        // Paths stored with or without a leading slash.
        $variants = [$path, '/' . $path];

        if (Schema::hasTable('application_documents')
            && DB::table('application_documents as d')
                ->leftJoin('applications as a', 'a.id', '=', 'd.application_id')
                ->whereIn('d.file_path', $variants)
                ->where(fn ($q) => $q->where('d.owner_id', $userId)->orWhere('a.applicant_user_id', $userId))
                ->exists()) {
            return true;
        }

        $applicationColumns = array_values(array_filter(
            ['payment_proof_path', 'waiver_path'],
            fn ($c) => Schema::hasColumn('applications', $c)
        ));
        if ($applicationColumns
            && DB::table('applications')
                ->where('applicant_user_id', $userId)
                ->where(function ($q) use ($applicationColumns, $variants) {
                    foreach ($applicationColumns as $c) {
                        $q->orWhereIn($c, $variants);
                    }
                })
                ->exists()) {
            return true;
        }

        if (Schema::hasTable('payment_submissions')) {
            $submissionColumns = array_values(array_filter(
                ['proof_path', 'waiver_path'],
                fn ($c) => Schema::hasColumn('payment_submissions', $c)
            ));
            if ($submissionColumns
                && DB::table('payment_submissions as p')
                    ->join('applications as a', 'a.id', '=', 'p.application_id')
                    ->where('a.applicant_user_id', $userId)
                    ->where(function ($q) use ($submissionColumns, $variants) {
                        foreach ($submissionColumns as $c) {
                            $q->orWhereIn('p.' . $c, $variants);
                        }
                    })
                    ->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('renewal_applications') && Schema::hasColumn('renewal_applications', 'payment_proof_path')
            && DB::table('renewal_applications')
                ->where('applicant_user_id', $userId)
                ->whereIn('payment_proof_path', $variants)
                ->exists()) {
            return true;
        }

        return false;
    }
}
