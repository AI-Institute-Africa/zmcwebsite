<?php

namespace App\Services;

use App\Models\Application;

/** Single place that decides what an accreditation application costs (config/fees.php). */
class AccreditationFeeService
{
    public function forApplication(Application $application): float
    {
        $requestType = $application->request_type ?? 'new';
        $scope = strtolower((string) ($application->journalist_scope ?? 'local'));
        $feeKey = $scope === 'foreign' ? "foreign_{$requestType}" : $requestType;

        $fee = config("fees.accreditation.{$feeKey}");
        $fee ??= config("fees.accreditation.{$requestType}");

        if ($fee === null) {
            throw new \InvalidArgumentException('No fee is configured for this accreditation request type.');
        }

        return (float) $fee;
    }
}
