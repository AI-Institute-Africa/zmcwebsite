<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AppealCommunication;
use App\Models\Complaint;
use App\Models\SystemConfig;
use App\Models\User;
use App\Support\CaseNotifier;
use App\Support\CaseSignature;
use App\Support\FileType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ResearchTrainingController extends Controller
{
    private const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    private const CLAIM_ROLES = ['complaints_officer', 'research_training'];
    private const ADMIN_ROLES = ['super_admin', 'director'];

    public function dashboard(Request $request)
    {
        $data = $this->dashboardData($request);
        return view('staff.research_training.dashboard', $data + ['page' => 'dashboard']);
    }

    public function register(Request $request)
    {
        $data = $this->dashboardData($request);
        return view('staff.research_training.dashboard', $data + ['page' => 'register']);
    }

    public function reports(Request $request)
    {
        $from = $request->date('from')?->startOfDay() ?? now()->copy()->startOfYear();
        $to = $request->date('to')?->endOfDay() ?? now()->copy()->endOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $base = Complaint::where('type', 'complaint')->whereBetween('created_at', [$from, $to]);
        $statusCounts = collect(self::STATUSES)->mapWithKeys(fn ($status) => [
            $status => (clone $base)->where('status', $status)->count(),
        ]);
        $priorityCounts = collect(self::PRIORITIES)->mapWithKeys(fn ($priority) => [
            $priority => (clone $base)->where('priority', $priority)->count(),
        ]);
        $monthly = [];
        $cursor = $from->copy()->startOfMonth();
        while ($cursor->lessThanOrEqualTo($to)) {
            $monthEnd = $cursor->copy()->endOfMonth();
            $monthly[] = [
                'label' => $cursor->format('M Y'),
                'count' => (clone $base)->whereBetween('created_at', [$cursor, $monthEnd])->count(),
                'resolved' => (clone $base)->whereIn('status', ['resolved', 'closed'])
                    ->whereBetween('created_at', [$cursor, $monthEnd])->count(),
            ];
            $cursor->addMonth();
        }

        if ($request->boolean('export')) return $this->export($request);
        return view('staff.research_training.reports', compact(
            'from', 'to', 'statusCounts', 'priorityCounts', 'monthly'
        ) + ['page' => 'reports']);
    }

    public function export(Request $request)
    {
        $query = Complaint::where('type', 'complaint')->with('handler')->latest('created_at');
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->input('from'));
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->input('to'));
        if ($request->filled('status') && in_array($request->input('status'), self::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }
        $rows = $query->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Received', 'Complainant', 'Email', 'Subject', 'Priority', 'Status', 'Handling Officer', 'Response Due']);
            foreach ($rows as $complaint) {
                fputcsv($out, [
                    $complaint->reference(),
                    $complaint->created_at?->toDateTimeString(), $complaint->full_name, $complaint->email,
                    $complaint->subject, $complaint->priority ?: 'normal', $complaint->status,
                    $complaint->handler?->name, $complaint->response_due_at?->toDateString(),
                ]);
            }
            fclose($out);
        }, 'complaints-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function downloads()
    {
        $complaints = Complaint::where('type', 'complaint')->whereNotNull('attachment_path')->latest('created_at')->get();
        $communications = AppealCommunication::whereHas('complaint', fn ($q) => $q->where('type', 'complaint'))
            ->whereNotNull('attachments')->with('complaint')->latest('created_at')->get();
        return view('staff.research_training.downloads', compact('complaints', 'communications') + ['page' => 'downloads']);
    }

    public function downloadAttachment(Complaint $complaint, ?int $communication = null, ?int $index = null)
    {
        abort_unless($complaint->type === 'complaint', 404);
        $path = $complaint->attachment_path;
        $name = $complaint->attachment_original_name ?: basename((string) $path);
        if ($communication) {
            $record = AppealCommunication::whereKey($communication)->where('complaint_id', $complaint->id)->firstOrFail();
            $attachment = collect($record->attachments ?? [])->get($index ?? 0);
            abort_unless(is_array($attachment) && !empty($attachment['path']), 404);
            $path = $attachment['path'];
            $name = $attachment['name'] ?? basename($path);
        }
        abort_unless($path && Storage::disk('public')->exists($path), 404);
        return Storage::disk('public')->download($path, $name);
    }

    public function settings()
    {
        $settings = SystemConfig::getValue('complaints.workflow', [
            'acknowledgement_enabled' => true,
            'default_response_days' => 10,
        ]);
        return view('staff.research_training.settings', compact('settings') + ['page' => 'settings']);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'acknowledgement_enabled' => ['nullable', 'boolean'],
            'default_response_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);
        SystemConfig::setValue('complaints.workflow', [
            'acknowledgement_enabled' => $request->boolean('acknowledgement_enabled'),
            'default_response_days' => (int) $data['default_response_days'],
        ]);
        return back()->with('success', 'Complaint workflow settings saved.');
    }

    /**
     * Claim an unowned complaint. The first eligible officer to open it wins and
     * nobody can be assigned in their place afterwards.
     */
    public function claim(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->type === 'complaint', 404);

        $user = $request->user();
        if (!$user->hasAnyRole(self::CLAIM_ROLES)) {
            return $this->claimResponse($request, false, 'Only a complaints officer can claim a complaint.', $complaint);
        }

        $claimed = $complaint->claimBy($user);
        $message = $claimed
            ? 'You are now handling this complaint.'
            : 'This complaint is already being handled by ' . ($complaint->handler?->name ?: 'another officer') . '.';

        return $this->claimResponse($request, $claimed, $message, $complaint);
    }

    private function claimResponse(Request $request, bool $ok, string $message, Complaint $complaint)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => $ok,
                'message' => $message,
                'owner' => $complaint->handler?->name,
                'owner_id' => $complaint->handled_by,
            ], $ok ? 200 : 409);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function update(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->type === 'complaint', 404);
        $user = $request->user();
        abort_unless($this->canManage($complaint, $user), 403, 'This complaint is being handled by another officer.');

        // First eligible officer to act on an unowned case becomes its owner.
        if (!$complaint->handled_by && $user->hasAnyRole(self::CLAIM_ROLES)) {
            $complaint->claimBy($user);
        }

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', self::STATUSES)],
            'priority' => ['required', 'in:' . implode(',', self::PRIORITIES)],
            'response_due_at' => ['nullable', 'date'],
        ]);
        $oldStatus = $complaint->status;
        $complaint->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'response_due_at' => $data['response_due_at'] ?? null,
            'handled_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : $complaint->handled_at,
            'first_responded_at' => $oldStatus === 'open' && $data['status'] !== 'open' && !$complaint->first_responded_at
                ? now() : $complaint->first_responded_at,
        ]);
        \App\Support\AuditTrail::log('complaint_update', $complaint, [
            'status' => $data['status'], 'priority' => $data['priority'],
        ]);

        // Notify the submitter when the complaint is reviewed (leaves "open").
        if ($oldStatus === 'open' && $data['status'] !== 'open') {
            $this->notifyReviewed($complaint->fresh());
        }
        return back()->with('success', 'Complaint workflow updated.');
    }

    public function reply(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->type === 'complaint', 404);
        $user = $request->user();
        abort_unless($this->canManage($complaint, $user), 403, 'This complaint is being handled by another officer.');

        if (!$complaint->handled_by && $user->hasAnyRole(self::CLAIM_ROLES)) {
            $complaint->claimBy($user);
        }

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'extensions:pdf,doc,docx,jpg,jpeg,png,xlsx,csv', 'max:10240'],
            'signature_data' => ['nullable', 'string', 'max:3000000'],
            'use_saved_signature' => ['nullable', 'boolean'],
            'save_signature' => ['nullable', 'boolean'],
            'finalise' => ['nullable', 'boolean'],
        ]);
        $files = array_values(array_filter($request->file('attachments', [])));
        if ($request->boolean('require_supporting_document') && count($files) === 0) {
            return back()->withErrors(['attachments' => 'Attach at least one supporting document before sending this response.']);
        }
        if (trim((string) ($data['body'] ?? '')) === '' && count($files) === 0) {
            return back()->withErrors(['body' => 'Write a response or attach a letter/document before sending.']);
        }

        $signature = CaseSignature::capture($request, $user);
        $stored = [];
        try {
            foreach ($files as $file) {
                $stored[] = [
                    'path' => $this->storePublicFile($file, 'complaints/responses', FileType::safeHashName($file)),
                    'name' => $file->getClientOriginalName(), 'mime' => FileType::safeUploadedMime($file),
                ];
            }

            $body = trim((string) ($data['body'] ?? ''));
            if ($body === '') {
                $body = 'Please find attached the Commission\'s response to your complaint.';
            }
            $mailBody = $body . "\n\nThis message is the Zimbabwe Media Commission's response to your complaint ("
                . $complaint->reference() . "). Please quote this reference in any follow-up."
                . CaseSignature::textBlock($signature);

            Mail::raw($mailBody, function ($mail) use ($complaint, $data, $stored) {
                $mail->to($complaint->email)->subject($data['subject']);
                foreach ($stored as $attachment) {
                    $mail->attach(Storage::disk('public')->path($attachment['path']), [
                        'as' => $attachment['name'], 'mime' => $attachment['mime'],
                    ]);
                }
            });

            AppealCommunication::create([
                'complaint_id' => $complaint->id, 'sender_id' => $user->id,
                'subject' => $data['subject'], 'body' => $body,
                'attachments' => $stored ?: null, 'signature' => $signature,
                'delivery_status' => 'sent', 'sent_at' => now(),
            ]);

            $finalise = $request->boolean('finalise');
            $complaint->update([
                'first_responded_at' => $complaint->first_responded_at ?: now(),
                'response_sent_at' => $complaint->response_sent_at ?: now(),
                'status' => $finalise ? 'resolved' : ($complaint->status === 'open' ? 'in_progress' : $complaint->status),
                'handled_at' => $finalise ? now() : $complaint->handled_at,
            ]);
        } catch (\Throwable $exception) {
            foreach ($stored as $attachment) Storage::disk('public')->delete($attachment['path']);
            report($exception);
            return back()->with('error', 'The response could not be sent. Check the email settings and try again.');
        }
        return back()->with('success', 'Response sent and recorded.');
    }

    /** Download the submitted complaint form as a PDF. */
    public function pdf(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->type === 'complaint', 404);
        abort_unless($this->canManage($complaint, $request->user()), 403);

        $owner = $complaint->handler;
        $pdf = Pdf::loadView('staff.research_training.complaint_pdf', [
            'complaint' => $complaint,
            'owner' => $owner,
            'signature' => CaseSignature::imageDataUri($owner?->signature_path),
            'logo' => $this->logoDataUri(),
        ])->setPaper('a4');

        return $pdf->download('complaint-' . $this->safeFilename($complaint->reference()) . '.pdf');
    }

    private function notifyReviewed(Complaint $complaint): void
    {
        $owner = $complaint->email
            ? User::whereRaw('LOWER(email) = ?', [strtolower($complaint->email)])->first()
            : null;

        if ($owner) {
            try {
                $owner->notify(new \App\Notifications\ComplaintStatusNotification($complaint));
            } catch (\Throwable $e) {
                \Log::warning('Complaint status notification failed: ' . $e->getMessage());
            }
            return;
        }

        CaseNotifier::emailReviewed($complaint);
    }

    /** The owner handles the case; directors and super admins may also act. */
    private function canManage(Complaint $complaint, ?User $user): bool
    {
        if (!$user) return false;
        if ($complaint->isOwnedBy($user)) return true;
        if (!$complaint->handled_by) return $user->hasAnyRole(array_merge(self::CLAIM_ROLES, self::ADMIN_ROLES));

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

    private function dashboardData(Request $request): array
    {
        $query = Complaint::where('type', 'complaint')->with('handler');
        if ($request->filled('status') && in_array($request->input('status'), self::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('priority') && in_array($request->input('priority'), self::PRIORITIES, true)) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(fn ($q) => $q->where('reference_number', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")->orWhere('message', 'like', "%{$search}%")
                ->orWhere('full_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        $complaints = $query->latest('created_at')->paginate(15)->withQueryString();
        $base = Complaint::where('type', 'complaint');
        $stats = [
            'total' => (clone $base)->count(), 'open' => (clone $base)->where('status', 'open')->count(),
            'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
            'resolved' => (clone $base)->where('status', 'resolved')->count(),
            'closed' => (clone $base)->where('status', 'closed')->count(),
            'this_month' => (clone $base)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'overdue' => (clone $base)->whereNotIn('status', ['resolved', 'closed'])->whereNotNull('response_due_at')->where('response_due_at', '<', now())->count(),
        ];
        return compact('complaints', 'stats');
    }
}
