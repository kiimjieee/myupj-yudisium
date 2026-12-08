<?php

namespace Tests\Unit;

use App\Models\Student;
use App\Models\YudisiumCandidate;
use App\Services\HistoricalKrsVerificationService;
use Tests\TestCase;

class HistoricalKrsVerificationServiceTest extends TestCase
{
    public function test_historical_not_yet_status_creates_a_hold(): void
    {
        $student = new Student();
        $student->forceFill(['legacy_snapshot' => [
            'status_krs' => ['found_in_source' => true, 'status' => 'Belum'],
        ]]);

        $this->assertTrue((new HistoricalKrsVerificationService())->hasHold($student, null));
    }

    public function test_manual_issue_remains_a_hold_even_when_a_later_import_says_sudah(): void
    {
        $student = new Student();
        $student->forceFill(['legacy_snapshot' => [
            'status_krs' => ['found_in_source' => true, 'status' => 'Sudah'],
        ]]);
        $candidate = new YudisiumCandidate();
        $candidate->forceFill(['eligibility_status' => 'needs_krs_verification']);
        $candidate->setAttribute('eligibility_snapshot', [
            'krs_verification' => ['status' => 'issue', 'reference' => 'REF-01'],
        ]);

        $this->assertTrue((new HistoricalKrsVerificationService())->hasHold($student, $candidate));
    }

    public function test_only_explicit_biro_clear_removes_historical_hold(): void
    {
        $student = new Student();
        $student->forceFill(['legacy_snapshot' => [
            'status_krs' => ['found_in_source' => true, 'status' => 'Belum'],
        ]]);
        $candidate = new YudisiumCandidate();
        $candidate->forceFill(['eligibility_status' => 'eligible']);
        $candidate->setAttribute('eligibility_snapshot', [
            'krs_verification' => ['status' => 'clear', 'reference' => 'REF-02'],
        ]);

        $this->assertFalse((new HistoricalKrsVerificationService())->hasHold($student, $candidate));
    }
}
