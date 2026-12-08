<?php

namespace App\Services;

use App\Models\Student;
use App\Models\YudisiumCandidate;

/**
 * Centralizes the hold rule for historical KRS data imported from legacy workbooks.
 * A hold can only be removed by an explicit Biro Pendidikan "clear" decision.
 */
class HistoricalKrsVerificationService
{
    public function isCleared(?YudisiumCandidate $candidate): bool
    {
        return data_get($candidate?->eligibility_snapshot, 'krs_verification.status') === 'clear';
    }

    public function hasHold(Student $student, ?YudisiumCandidate $candidate): bool
    {
        if ($this->isCleared($candidate)) {
            return false;
        }

        $manualStatus = data_get($candidate?->eligibility_snapshot, 'krs_verification.status');
        if ($candidate?->eligibility_status === 'needs_krs_verification' || $manualStatus === 'issue') {
            return true;
        }

        $foundInSource = (bool) data_get($student->legacy_snapshot, 'status_krs.found_in_source', false);
        $sourceStatus = strtolower(trim((string) data_get($student->legacy_snapshot, 'status_krs.status', '')));

        return $foundInSource && $sourceStatus !== 'sudah';
    }
}
