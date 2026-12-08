<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('yudisium_applications') || !Schema::hasTable('application_reviews')) {
            return;
        }

        $applications = DB::table('yudisium_applications')
            ->whereIn('status', ['prodi_review', 'unit_review'])
            ->orderBy('id')
            ->get();

        foreach ($applications as $application) {
            $student = DB::table('students')->where('id', $application->student_id)->first();
            $oldReview = DB::table('application_reviews')
                ->where('application_id', $application->id)
                ->where('stage', 'prodi')
                ->first();

            $reviewerRoles = [];
            if ($oldReview?->reviewer_id) {
                if (Schema::hasTable('user_roles')) {
                    $reviewerRoles = DB::table('user_roles')
                        ->where('user_id', $oldReview->reviewer_id)
                        ->pluck('role')->map(fn ($role) => (string) $role)->all();
                }
                $rawRole = DB::table('users')->where('id', $oldReview->reviewer_id)->value('role');
                if ($rawRole) $reviewerRoles[] = (string) $rawRole;
            }
            $reviewerRoles = array_values(array_unique($reviewerRoles));

            $reviewerStage = in_array('dosen_pa', $reviewerRoles, true) && !in_array('kaprodi', $reviewerRoles, true)
                ? 'dosen_pa'
                : 'kaprodi';

            $advisorId = $student->advisor_user_id ?? null;
            $advisorActive = false;
            if ($advisorId) {
                $advisorActive = DB::table('users')
                    ->where('id', $advisorId)
                    ->where('is_active', true)
                    ->exists();
            }

            $targetStatus = $application->status;
            $newStage = $reviewerStage;

            if ($application->status === 'prodi_review') {
                if ($oldReview && $oldReview->status === 'approved' && $reviewerStage === 'kaprodi') {
                    // Kaprodi sudah menyetujui pada alur lama: lanjutkan langsung ke Unit/Biro.
                    $targetStatus = 'unit_review';
                } elseif ($oldReview && $oldReview->status === 'approved' && $reviewerStage === 'dosen_pa') {
                    // Dosen PA sudah menyetujui: sekarang menunggu persetujuan Kaprodi.
                    $targetStatus = 'kaprodi_review';
                } else {
                    // Pengajuan lama yang belum diputuskan dimulai dari Dosen PA bila tersedia.
                    $newStage = $advisorActive ? 'dosen_pa' : 'kaprodi';
                    $targetStatus = $advisorActive ? 'dosen_pa_review' : 'kaprodi_review';
                }
            } elseif ($application->status === 'unit_review') {
                if ($oldReview && $oldReview->status === 'approved' && $reviewerStage === 'dosen_pa') {
                    // Pada alur lama Dosen PA dapat melewati persetujuan Kaprodi; kembalikan ke antrean Kaprodi.
                    $targetStatus = 'kaprodi_review';
                    $newStage = 'dosen_pa';
                } else {
                    // Aplikasi yang sudah masuk Unit dianggap sudah disetujui Kaprodi.
                    $targetStatus = 'unit_review';
                    $newStage = 'kaprodi';
                }
            }

            if ($oldReview) {
                DB::table('application_reviews')->where('id', $oldReview->id)->update([
                    'stage' => $newStage,
                    'updated_at' => now(),
                ]);
            }

            if ($targetStatus === 'unit_review') {
                $this->ensureReviewRow($application->id, 'kaprodi', 'approved', $oldReview?->reviewer_id, 'Persetujuan Kaprodi dipertahankan dari alur versi sebelumnya.');
                // Pengajuan yang sudah disetujui Kaprodi pada versi lama belum melewati tahap Dosen PA terpisah.
                $this->ensureReviewRow($application->id, 'dosen_pa', 'skipped', null, 'Tahap Dosen PA terpisah belum diterapkan saat pengajuan ini diproses.');
            } elseif ($targetStatus === 'kaprodi_review' && $newStage === 'dosen_pa') {
                $this->ensureReviewRow($application->id, 'dosen_pa', 'approved', $oldReview?->reviewer_id, 'Persetujuan Dosen PA dari alur versi sebelumnya dipertahankan.');
                $this->ensureReviewRow($application->id, 'kaprodi', 'pending', null, null);
            } elseif ($targetStatus === 'dosen_pa_review') {
                $this->ensureReviewRow($application->id, 'dosen_pa', 'pending', null, null);
                $this->ensureReviewRow($application->id, 'kaprodi', 'pending', null, null);
            } elseif ($targetStatus === 'kaprodi_review') {
                $this->ensureReviewRow($application->id, 'kaprodi', 'pending', null, null);
            }

            if ($targetStatus !== $application->status) {
                DB::table('yudisium_applications')->where('id', $application->id)->update([
                    'status' => $targetStatus,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function ensureReviewRow(int $applicationId, string $stage, string $status, ?int $reviewerId, ?string $note): void
    {
        $existing = DB::table('application_reviews')
            ->where('application_id', $applicationId)
            ->where('stage', $stage)
            ->first();

        if ($existing) return;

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
        // This data migration preserves previous reviewer history; no destructive rollback.
    }
};
