<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DownloadsController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $docs = ApplicationDocument::query()
            ->whereHas('application', function ($q) use ($user) {
                $q->where('applicant_user_id', $user->id);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('portal.downloads.index', [
            'docs' => $docs,
            'portal' => $request->get('portal', 'accreditation'),
        ]);
    }

    public function download(Request $request, ApplicationDocument $doc)
    {
        $user = Auth::user();
        abort_unless($doc->application && $doc->application->applicant_user_id === $user->id, 403);

        $downloadName = $doc->original_name ?: basename($doc->file_path ?? 'document');
        $relPath = ltrim((string) $doc->file_path, '/');

        foreach (['local', 'public'] as $disk) {
            try {
                if ($relPath !== '' && Storage::disk($disk)->exists($relPath)) {
                    return Storage::disk($disk)->download($relPath, $downloadName);
                }
            } catch (\Throwable $e) {
                // disk not configured - ignore
            }
        }

        // Legacy DB-byte fallback (used by some document records).
        if (\Schema::hasColumn($doc->getTable(), 'file_data')) {
            $data = $doc->getAttribute('file_data');
            if (is_resource($data)) {
                $data = stream_get_contents($data);
            }
            if (is_string($data) && $data !== '') {
                return response($data, 200, [
                    'Content-Type' => $doc->mime ?: 'application/octet-stream',
                    'Content-Disposition' => 'attachment; filename="' . addslashes($downloadName) . '"',
                ]);
            }
        }

        abort(404);
    }
}
