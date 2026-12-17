<?php

namespace App\Http\Controllers\Staff\Appeals;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\User;
use App\Support\CaseNotifier;
use App\Support\CaseSignature;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppealController extends Controller
{
    private const CLAIM_ROLES = ['public_info_compliance'];
    private const ADMIN_ROLES = ['super_admin', 'director'];

    public function __construct()
    {
        $this->middleware(['auth', 'role:public_info_compliance|super_admin|director']);
    }

    public function index(Request $request)
    {
        $query = Complaint::where('type', 'appeal')->with(['category', 'handler']);

        // Search
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('subject', 'like', "%{$s}%")
                  ->orWhere('reference_number', 'like', "%{$s}%");
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Payment Filter
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $appeals = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('staff.appeals.index', compact('appeals'));
    }

    public function show(Request $request, Complaint $appeal)
    {
        if ($appeal->type !== 'appeal') {
            abort(404, 'Not a FOIA appeal');
        }

        // First eligible officer to open the appeal claims it; nobody can be
        // assigned in their place afterwards.
        $user = $request->user();
        if (!$appeal->handled_by && $user->hasAnyRole(self::CLAIM_ROLES)) {
            $appeal->claimBy($user);
        }

        $appeal->load(['category', 'handler', 'communications.sender', 'appealPayments']);

        return view('staff.appeals.show', compact('appeal'));
    }

    public function updateStatus(Request $request, Complaint $appeal)
    {
        if ($appeal->type !== 'appeal') {
            return back()->with('error', 'Invalid request.');
        }
        abort_unless($this->canManage($appeal, $request->user()), 403, 'This appeal is being handled by another officer.');

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,under_review,awaiting_information,response_sent,resolved,rejected,closed',
        ]);

        $oldStatus = $appeal->status;
        $appeal->update([
            'status' => $validated['status'],
            'handled_at' => in_array($validated['status'], ['response_sent', 'resolved', 'rejected', 'closed'], true)
                ? ($appeal->handled_at ?: now()) : $appeal->handled_at,
        ]);

        \App\Support\AuditTrail::log('appeal_status_changed', $appeal, [
            'appeal_id' => $appeal->id,
            'reference' => $appeal->reference_number,
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $validated['status']],
            'new_status' => $validated['status']
        ]);

        // Automated "reviewed" message to the submitter.
        if (in_array($oldStatus, ['open', 'pending_payment', 'paid'], true)
            && in_array($validated['status'], ['in_progress', 'under_review'], true)) {
            CaseNotifier::emailReviewed($appeal->fresh());
        }

        return back()->with('success', 'Appeal status updated successfully.');
    }

    public function addNote(Request $request, Complaint $appeal)
    {
        if ($appeal->type !== 'appeal') {
            return back()->with('error', 'Invalid request.');
        }
        abort_unless($this->canManage($appeal, $request->user()), 403, 'This appeal is being handled by another officer.');

        $validated = $request->validate([
            'internal_notes' => 'required|string|max:10000',
        ]);

        $previousNotes = $appeal->internal_notes;
        $appeal->update([
            'internal_notes' => $validated['internal_notes']
        ]);

        \App\Support\AuditTrail::log('appeal_internal_note_updated', $appeal, [
            'appeal_id' => $appeal->id,
            'reference' => $appeal->reference_number,
            'notes_changed' => $previousNotes !== $validated['internal_notes'],
        ]);

        return back()->with('success', 'Internal notes updated.');
    }

    /** Download the submitted appeal form as a PDF. */
    public function pdf(Request $request, Complaint $appeal)
    {
        abort_unless($appeal->type === 'appeal', 404);
        abort_unless($this->canManage($appeal, $request->user()), 403);

        $owner = $appeal->handler;
        $pdf = Pdf::loadView('staff.appeals.appeal_pdf', [
            'appeal' => $appeal,
            'owner' => $owner,
            'signature' => CaseSignature::imageDataUri($owner?->signature_path),
            'logo' => $this->logoDataUri(),
        ])->setPaper('a4');

        return $pdf->download('appeal-' . $this->safeFilename($appeal->reference()) . '.pdf');
    }

    private function canManage(Complaint $appeal, ?User $user): bool
    {
        if (!$user) return false;
        if ($appeal->isOwnedBy($user)) return true;
        if (!$appeal->handled_by) return $user->hasAnyRole(array_merge(self::CLAIM_ROLES, self::ADMIN_ROLES));

        return $user->hasAnyRole(self::ADMIN_ROLES);
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('zmc_logo.png');
        if (!is_file($path)) {
            $path = public_path('images/zmc_logo.png');
        }

        return is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
    }

    private function safeFilename(string $reference): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9\-_.]+/', '-', $reference), '-');
    }
}
