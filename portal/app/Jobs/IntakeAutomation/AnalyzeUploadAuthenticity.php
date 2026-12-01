<?php

namespace App\Jobs\IntakeAutomation;

use App\Models\ApplicationDocument;
use App\Models\DocumentAuthenticityCheck;
use App\Models\OfficerFollowUp;
use App\Services\AI\MediaAuthenticityService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Runs the advisory tamper / AI-generation check on one uploaded document and
 * records the result for officers. Failures are logged and never block an application.
 */
class AnalyzeUploadAuthenticity implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $backoff = [30];

    public function __construct(public int $documentId)
    {
    }

    public function handle(MediaAuthenticityService $service): void
    {
        if (!config('intake-automation.enabled', true) || !config('intake-automation.authenticity.enabled', true)) {
            return;
        }

        $doc = ApplicationDocument::find($this->documentId);
        if (!$doc || !$doc->is_current || !$service->isAnalysable($doc)) {
            return;
        }

        try {
            $result = $service->analyze($doc);
        } catch (\Throwable $e) {
            Log::warning('Authenticity analysis failed', ['document_id' => $doc->id, 'error' => $e->getMessage()]);

            return;
        }

        $existing = DocumentAuthenticityCheck::where('application_document_id', $doc->id)->first();

        // Keep an officer's review if the verdict has not worsened.
        $check = DocumentAuthenticityCheck::updateOrCreate(
            ['application_document_id' => $doc->id],
            [
                'application_id' => $doc->application_id,
                'doc_type' => $doc->doc_type,
                'risk' => $result['risk'],
                'score' => $result['score'],
                'signals' => $result['signals'],
                'ai_ran' => $result['ai_ran'],
                'ai_summary' => $result['ai_summary'],
            ]
        );

        if ($existing && $existing->reviewed_at && $existing->score >= $result['score']) {
            $check->update(['reviewed_by' => $existing->reviewed_by, 'reviewed_at' => $existing->reviewed_at, 'review_note' => $existing->review_note]);
        }

        // Route flagged documents to the officer follow-up queue (once per document).
        // officer_followups.type is an enum (expiry, renewal, verification, compliance): "verification" fits.
        if ($check->isFlagged() && !$check->reviewed_at) {
            try {
                $exists = OfficerFollowUp::where('type', 'verification')
                    ->where('entity_type', ApplicationDocument::class)
                    ->where('entity_id', $doc->id)
                    ->exists();

                if (!$exists) {
                    OfficerFollowUp::create([
                        'type' => 'verification',
                        'status' => 'open',
                        'title' => ucfirst($check->risk) . '-risk document flagged: ' . str_replace('_', ' ', (string) $doc->doc_type),
                        'notes' => implode('; ', array_column($result['signals'], 'label')),
                        'entity_type' => ApplicationDocument::class,
                        'entity_id' => $doc->id,
                        'due_date' => now()->addDays(3)->toDateString(),
                    ]);
                }
            } catch (\Throwable $e) {
                // The flag itself is already saved; a follow-up problem must not fail the job.
                Log::warning('Authenticity follow-up could not be created', ['document_id' => $doc->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
