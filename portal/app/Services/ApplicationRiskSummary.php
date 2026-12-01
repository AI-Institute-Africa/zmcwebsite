<?php

namespace App\Services;

use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\DocumentAuthenticityCheck;
use Illuminate\Support\Facades\DB;

/**
 * Advisory risk summary for officers, built only from data the portal really records:
 * authenticity checks, identity numbers or files reused by other applicants, earlier
 * rejections, and an employer-reported departure. It never decides an application.
 */
class ApplicationRiskSummary
{
    /** @return array{level:string, score:int, signals:array<int, array{label:string, weight:int}>}|null */
    public function summarize(Application $application): ?array
    {
        try {
            $signals = [];

            // 1) Automatic authenticity flags that nobody has reviewed yet.
            $flags = DocumentAuthenticityCheck::where('application_id', $application->id)
                ->whereIn('risk', ['medium', 'high'])
                ->whereNull('reviewed_at')
                ->get(['doc_type', 'risk']);
            foreach ($flags as $f) {
                $signals[] = [
                    'label' => 'Authenticity check flagged ' . str_replace('_', ' ', (string) $f->doc_type) . " ({$f->risk} risk)",
                    'weight' => $f->risk === 'high' ? 35 : 20,
                ];
            }

            // 2) Identity number already used by a different applicant.
            $form = (array) ($application->form_data ?? []);
            foreach (['national_reg_no' => 'National ID', 'passport_no' => 'Passport number'] as $key => $label) {
                $value = trim((string) ($form[$key] ?? ''));
                if ($value === '') {
                    continue;
                }
                $others = Application::where('id', '!=', $application->id)
                    ->where('applicant_user_id', '!=', $application->applicant_user_id)
                    ->where("form_data->{$key}", $value)
                    ->count();
                if ($others > 0) {
                    $signals[] = ['label' => "{$label} also appears on {$others} application(s) from other applicants", 'weight' => 40];
                }
            }

            // 3) Identical files submitted by a different applicant.
            $reused = DB::table('application_documents as d')
                ->join('application_documents as o', 'o.sha256', '=', 'd.sha256')
                ->join('applications as oa', 'oa.id', '=', 'o.application_id')
                ->where('d.application_id', $application->id)
                ->whereNotNull('d.sha256')
                ->where('oa.applicant_user_id', '!=', $application->applicant_user_id)
                ->distinct()
                ->count('d.id');
            if ($reused > 0) {
                $signals[] = ['label' => "{$reused} uploaded file(s) identical to files from other applicants", 'weight' => 30];
            }

            // 4) Earlier rejected applications by the same applicant.
            $rejected = Application::where('applicant_user_id', $application->applicant_user_id)
                ->where('id', '!=', $application->id)
                ->whereIn('status', [Application::OFFICER_REJECTED, Application::REGISTRAR_REJECTED])
                ->count();
            if ($rejected > 0) {
                $signals[] = ['label' => "{$rejected} earlier application(s) by this applicant were rejected", 'weight' => 15];
            }

            // 5) Employer says the practitioner has left.
            if (AccreditationRecord::employerLeftNotice($application->applicant_user_id)) {
                $signals[] = ['label' => 'Employer reports this practitioner has left the organisation', 'weight' => 25];
            }

            $score = min(100, array_sum(array_column($signals, 'weight')));

            return [
                'level' => $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low'),
                'score' => $score,
                'signals' => $signals,
            ];
        } catch (\Throwable $e) {
            // A problem here must never stop an officer opening an application.
            \Log::warning('Risk summary failed: ' . $e->getMessage());

            return null;
        }
    }
}
