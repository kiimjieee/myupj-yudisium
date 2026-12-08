<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('yudisium_applications') || !Schema::hasTable('students') || !Schema::hasTable('users')) {
            return;
        }

        $legacyApplications = DB::table('yudisium_applications')->where('status', 'prodi_review')->get();
        foreach ($legacyApplications as $application) {
            $student = DB::table('students')->where('id', $application->student_id)->first();
            $advisorId = $student->advisor_user_id ?? null;
            $advisorIsActive = false;

            if ($advisorId) {
                $advisorIsActive = DB::table('users')->where('id', $advisorId)->where('is_active', true)->exists();
                if ($advisorIsActive && Schema::hasTable('user_roles')) {
                    $advisorIsActive = DB::table('user_roles')->where('user_id', $advisorId)->where('role', 'dosen_pa')->exists();
                } elseif ($advisorIsActive) {
                    $advisorIsActive = DB::table('users')->where('id', $advisorId)->where('role', 'dosen_pa')->exists();
                }
            }

            $nextStatus = $advisorIsActive ? 'dosen_pa_review' : 'kaprodi_review';
            DB::table('yudisium_applications')->where('id', $application->id)->update([
                'status' => $nextStatus,
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('application_reviews')) {
                $now = now();
                DB::table('application_reviews')->updateOrInsert(
                    ['application_id' => $application->id, 'stage' => 'dosen_pa'],
                    [
                        'status' => $advisorIsActive ? 'pending' : 'skipped',
                        'reviewer_id' => null,
                        'note' => $advisorIsActive ? null : 'Tidak ada Dosen PA aktif yang tertaut pada data mahasiswa.',
                        'reviewed_at' => $advisorIsActive ? null : $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
                DB::table('application_reviews')->updateOrInsert(
                    ['application_id' => $application->id, 'stage' => 'kaprodi'],
                    [
                        'status' => 'pending',
                        'reviewer_id' => null,
                        'note' => null,
                        'reviewed_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Do not move applications backward; historical review routing is not safely reversible.
    }
};
