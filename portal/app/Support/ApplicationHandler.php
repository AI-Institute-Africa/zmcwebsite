<?php

namespace App\Support;

use App\Models\Application;

/**
 * One place that answers "who is handling this application, and at what
 * workflow level?". Tables used to print a dash whenever assigned_officer_id
 * had been cleared on a hand-off, even though a person had clearly worked the
 * file. This resolves the current handler from the available evidence and
 * describes the workflow stage as a multi-level department path.
 */
class ApplicationHandler
{
    /**
     * Workflow ladder. Each level is a "department" the file passes through.
     * Order is the real routing order of the portal.
     */
    public const LADDER = [
        1 => 'Applicant',
        2 => 'Accreditation',
        3 => 'Registrar',
        4 => 'Accounts & Payments',
        5 => 'Production',
        6 => 'Issued',
    ];

    /** stageForStatus() value => ladder level. */
    private const STAGE_LEVELS = [
        'applicant_payment'     => 1,
        'applicant_correction'  => 1,
        'accreditation_officer' => 2,
        'officer_review'        => 2,
        'officer_fix'           => 2,
        'registrar'             => 3,
        'registrar_special_review' => 3,
        'accounts_payments'     => 4,
        'accounts_verification' => 4,
        'accounts_verification_reg_fee' => 4,
        'accounts_special_review' => 4,
        'production'            => 5,
        'production_queue'      => 5,
        'ready_for_collection'  => 5,
        'collection'            => 5,
        'issued'                => 6,
    ];

    public static function totalLevels(): int
    {
        return count(self::LADDER);
    }

    /** Ladder level for the application's current workflow position. */
    public static function level(Application $application): int
    {
        if ($application->isHeldByApplicant()) {
            return 1;
        }

        $status = (string) $application->status;
        if ($status === Application::ISSUED) {
            return 6;
        }
        // A plain submitted application is waiting on the applicant's payment.
        if ($status === Application::SUBMITTED) {
            return 1;
        }

        $level = self::STAGE_LEVELS[$application->current_stage ?? ''] ?? null;
        if ($level !== null) {
            return $level;
        }

        $stage = Application::stageForStatus($status);

        return self::STAGE_LEVELS[$stage] ?? 2;
    }

    public static function department(Application $application): string
    {
        return self::LADDER[self::level($application)] ?? 'ZMC';
    }

    /**
     * Multi-level breadcrumb, e.g. ["ZMC", "Accounts & Payments", "Under Accounts Review"].
     *
     * @return array<int, string>
     */
    public static function path(Application $application): array
    {
        $statusLabel = ApplicationStatus::label($application->status);

        return array_values(array_filter([
            'ZMC',
            self::department($application),
            $statusLabel !== '' && $statusLabel !== '—' ? $statusLabel : null,
        ]));
    }

    /** Short human summary used under a name: "Accounts & Payments · level 4 of 6". */
    public static function departmentSummary(Application $application): string
    {
        return self::department($application) . ' · level ' . self::level($application) . ' of ' . self::totalLevels();
    }

    /**
     * Best available name for the person currently handling/reviewing the file.
     * Never returns a dash.
     */
    public static function name(Application $application): string
    {
        if ($application->isHeldByApplicant()) {
            return $application->applicant?->name
                ?? $application->heldBy()?->name
                ?? 'Applicant';
        }

        $applicantId = (int) ($application->applicant_user_id ?? 0);
        $lockedBy = $application->lockedBy;

        $lastActionBy = $application->lastActionBy;

        foreach ([
            ($lockedBy && (int) $lockedBy->id !== $applicantId) ? $lockedBy->name : null,
            $application->assignedOfficer?->name,
            ($lastActionBy && (int) $lastActionBy->id !== $applicantId) ? $lastActionBy->name : null,
        ] as $candidate) {
            if (filled($candidate)) {
                return $candidate;
            }
        }

        return 'Unassigned';
    }

    /**
     * Compact payload for views, JSON modals and tests.
     *
     * @return array{name:string, department:string, level:int, total_levels:int, path:array<int,string>, summary:string, is_applicant_hold:bool, assigned:?string, locked:?string, last_action:?string}
     */
    public static function person(Application $application): array
    {
        return [
            'name'              => self::name($application),
            'department'        => self::department($application),
            'level'             => self::level($application),
            'total_levels'      => self::totalLevels(),
            'path'              => self::path($application),
            'summary'           => self::departmentSummary($application),
            'is_applicant_hold' => $application->isHeldByApplicant(),
            'assigned'          => $application->assignedOfficer?->name,
            'locked'            => $application->lockedBy?->name,
            'last_action'       => $application->lastActionBy?->name,
        ];
    }
}
