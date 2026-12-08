<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('application_reviews') || !Schema::hasTable('yudisium_applications')) {
            return;
        }

        // "prodi" was the old generic review stage. Resolve it to the actual reviewer
        // role so the live workflow only uses dosen_pa -> kaprodi -> unit_review.
        $legacyReviews = DB::table('application_reviews')
            ->where('stage', 'prodi')
            ->orderBy('id')
            ->get();

        foreach ($legacyReviews as $review) {
            $application = DB::table('yudisium_applications')->where('id', $review->application_id)->first();
            if (!$application) {
                continue;
            }

            $student = DB::table('students')->where('id', $application->student_id)->first();
            $roleNames = [];
            if ($review->reviewer_id) {
                if (Schema::hasTable('user_roles')) {
                    $roleNames = DB::table('user_roles')
                        ->where('user_id', $review->reviewer_id)
                        ->pluck('role')
                        ->map(fn ($role) => (string) $role)
                        ->all();
                }
                if (Schema::hasTable('users')) {
                    $legacyRole = DB::table('users')->where('id', $review->reviewer_id)->value('role');
                    if ($legacyRole) {
                        $roleNames[] = (string) $legacyRole;
                    }
                }
            }

            $isAdvisor = $student && $review->reviewer_id
                && (int) $student->advisor_user_id === (int) $review->reviewer_id;
            $isDosenPa = $isAdvisor || (in_array('dosen_pa', $roleNames, true) && !in_array('kaprodi', $roleNames, true));
            $newStage = $isDosenPa ? 'dosen_pa' : 'kaprodi';

            $existing = DB::table('application_reviews')
                ->where('application_id', $review->application_id)
                ->where('stage', $newStage)
                ->first();

            if ($existing) {
                // Preserve a completed legacy decision over an empty/pending placeholder.
                if (in_array($existing->status, ['pending', ''], true) && !in_array($review->status, ['pending', ''], true)) {
                    DB::table('application_reviews')->where('id', $existing->id)->update([
                        'status' => $review->status,
                        'reviewer_id' => $review->reviewer_id,
                        'note' => $review->note,
                        'reviewed_at' => $review->reviewed_at,
                        'updated_at' => now(),
                    ]);
                }
                DB::table('application_reviews')->where('id', $review->id)->delete();
            } else {
                DB::table('application_reviews')->where('id', $review->id)->update([
                    'stage' => $newStage,
                    'updated_at' => now(),
                ]);
            }
        }

        // Any old generic application status is converted to the explicit queue.
        $legacyApplications = DB::table('yudisium_applications')
            ->where('status', 'prodi_review')
            ->orderBy('id')
            ->get();

        foreach ($legacyApplications as $application) {
            $dosenPa = DB::table('application_reviews')
                ->where('application_id', $application->id)
                ->where('stage', 'dosen_pa')
                ->first();
            $kaprodi = DB::table('application_reviews')
                ->where('application_id', $application->id)
                ->where('stage', 'kaprodi')
                ->first();

            if ($dosenPa && $dosenPa->status === 'approved') {
                $this->ensureReview($application->id, 'kaprodi', 'pending', null, null);
                $targetStatus = 'kaprodi_review';
            } elseif ($kaprodi && $kaprodi->status === 'approved') {
                $this->ensureReview($application->id, 'dosen_pa', 'skipped', null, 'Tahap Dosen PA terpisah belum diterapkan saat pengajuan ini diproses.');
                $targetStatus = 'unit_review';
            } else {
                $student = DB::table('students')->where('id', $application->student_id)->first();
                $advisorActive = $student && $student->advisor_user_id
                    && DB::table('users')->where('id', $student->advisor_user_id)->where('is_active', true)->exists();

                if ($advisorActive) {
                    $this->ensureReview($application->id, 'dosen_pa', 'pending', null, null);
                    $this->ensureReview($application->id, 'kaprodi', 'pending', null, null);
                    $targetStatus = 'dosen_pa_review';
                } else {
                    $this->ensureReview($application->id, 'dosen_pa', 'skipped', null, 'Tidak ada Dosen PA aktif yang tertaut.');
                    $this->ensureReview($application->id, 'kaprodi', 'pending', null, null);
                    $targetStatus = 'kaprodi_review';
                }
            }

            DB::table('yudisium_applications')->where('id', $application->id)->update([
                'status' => $targetStatus,
                'updated_at' => now(),
            ]);
        }

        // Completed historical applications did not always record Dosen PA and
        // Kaprodi as separate stages. Mark an unrecorded stage as skipped rather
        // than inventing a formal approval in the audit history.
        $completedApplications = DB::table('yudisium_applications')
            ->whereIn('status', ['terdaftar', 'final_checked'])
            ->orderBy('id')
            ->get();
        foreach ($completedApplications as $application) {
            $this->ensureReview(
                $application->id,
                'dosen_pa',
                'skipped',
                null,
                'Tahap Dosen PA terpisah belum diterapkan pada alur historis.'
            );
            $this->ensureReview(
                $application->id,
                'kaprodi',
                'skipped',
                null,
                'Tahap persetujuan Kaprodi terpisah belum dicatat pada alur historis.'
            );
        }

        // If a legacy Dosen PA decision had already moved an application into units,
        // require the separate Kaprodi approval before it can proceed further.
        if (Schema::hasTable('students')) {
            $unitStageDpa = DB::table('yudisium_applications as a')
                ->join('application_reviews as r', function ($join) {
                    $join->on('r.application_id', '=', 'a.id')->where('r.stage', '=', 'dosen_pa');
                })
                ->where('a.status', 'unit_review')
                ->where('r.status', 'approved')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('application_reviews as kr')
                        ->whereColumn('kr.application_id', 'a.id')
                        ->where('kr.stage', 'kaprodi')
                        ->where('kr.status', 'approved');
                })
                ->select('a.id')
                ->get();

            foreach ($unitStageDpa as $row) {
                $this->ensureReview($row->id, 'kaprodi', 'pending', null, null);
                DB::table('yudisium_applications')->where('id', $row->id)->update([
                    'status' => 'kaprodi_review',
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function ensureReview(int $applicationId, string $stage, string $status, ?int $reviewerId, ?string $note): void
    {
        $existing = DB::table('application_reviews')
            ->where('application_id', $applicationId)
            ->where('stage', $stage)
            ->first();

        if ($existing) {
            return;
        }

        DB::table('application_reviews')->insert([
            'application_id' => $applicationId,
            'stage' => $stage,
            'status' => $status,
            'reviewer_id' => $reviewerId,
            'note' => $note,
            'reviewed_at' => $status === 'pending' ? null : now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Data migration only; preserve reviewer history on rollback.
    }
};
