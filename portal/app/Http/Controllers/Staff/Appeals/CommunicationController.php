<?php

namespace App\Http\Controllers\Staff\Appeals;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\AppealCommunication;
use App\Support\CaseSignature;
use App\Support\FileType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CommunicationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:public_info_compliance|super_admin|director']);
    }

    public function store(Request $request, Complaint $appeal)
    {
        if ($appeal->type !== 'appeal') {
            return back()->with('error', 'Invalid request.');
        }

        $user = $request->user();
        abort_unless($this->canManage($appeal, $user), 403, 'This appeal is being handled by another officer.');

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'nullable|string|max:10000',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|extensions:pdf,doc,docx,jpg,jpeg,png,xlsx,csv|max:10240',
            'signature_data' => 'nullable|string|max:3000000',
            'use_saved_signature' => 'nullable|boolean',
            'save_signature' => 'nullable|boolean',
            'finalise' => 'nullable|boolean',
        ]);

        $files = array_values(array_filter($request->file('attachments', [])));
        if (trim((string) ($validated['body'] ?? '')) === '' && count($files) === 0) {
            return back()->withErrors(['body' => 'Write a response or attach a letter/document before sending.']);
        }

        $signature = CaseSignature::capture($request, $user);
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = [
                    'path' => $this->storePublicFile($file, 'appeals/responses', FileType::safeHashName($file)),
                    'name' => $file->getClientOriginalName(),
                    'mime' => FileType::safeUploadedMime($file),
                ];
            }

            $body = trim((string) ($validated['body'] ?? ''));
            if ($body === '') {
                $body = 'Please find attached the Commission\'s response to your appeal.';
            }

            $mailBody = $body . "\n\nThis message is the Zimbabwe Media Commission's response to your FOIA appeal ("
                . $appeal->reference() . "). Please quote this reference in any follow-up."
                . CaseSignature::textBlock($signature);

            Mail::raw($mailBody, function ($message) use ($appeal, $validated, $stored) {
                $message->to($appeal->email)->subject($validated['subject']);
                foreach ($stored as $attachment) {
                    $message->attach(Storage::disk('public')->path($attachment['path']), [
                        'as' => $attachment['name'], 'mime' => $attachment['mime'],
                    ]);
                }
            });

            AppealCommunication::create([
                'complaint_id' => $appeal->id,
                'sender_id' => Auth::id(),
                'subject' => $validated['subject'],
                'body' => $body,
                'attachments' => $stored ?: null,
                'signature' => $signature,
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            $finalise = $request->boolean('finalise');
            $appeal->update([
                'first_responded_at' => $appeal->first_responded_at ?: now(),
                'response_sent_at' => $appeal->response_sent_at ?: now(),
                'status' => $finalise ? 'response_sent' : ($appeal->status === 'open' ? 'in_progress' : $appeal->status),
                'handled_at' => $finalise ? now() : $appeal->handled_at,
            ]);

            \App\Support\AuditTrail::log('appeal_communication_sent', $appeal, [
                'appeal_id' => $appeal->id,
                'subject' => $validated['subject'],
                'attachments' => count($stored),
            ]);

            return back()->with('success', 'Response sent to the applicant and recorded.');
        } catch (\Throwable $exception) {
            foreach ($stored as $attachment) {
                Storage::disk('public')->delete($attachment['path']);
            }
            report($exception);
            return back()->with('error', 'Failed to send the response: ' . $exception->getMessage());
        }
    }

    private function canManage(Complaint $appeal, $user): bool
    {
        if (!$user) return false;
        if ($appeal->isOwnedBy($user)) return true;
        if (!$appeal->handled_by) return $user->hasAnyRole(['public_info_compliance', 'super_admin', 'director']);

        return $user->hasAnyRole(['super_admin', 'director']);
    }
}
