<?php

namespace Database\Seeders;

use App\Models\RequirementFulfillment;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RestoreAcademicFulfillmentsSeeder extends Seeder
{
    /**
     * Restore source-confirmed academic fulfillment rows from the saved candidate
     * snapshot. Document rows are intentionally never touched.
     *
     * Only candidates explicitly marked eligible_source are restored. Students
     * without an item-level source snapshot are left unchanged rather than guessed.
     */
    public function run(): void
    {
        $statusMap = [
            'passed' => 'terpenuhi',
            'failed' => 'belum_terpenuhi',
            'pending' => 'perlu_validasi',
        ];

        $ruleSuffixToLabel = [
            'total_sks' => 'total sks',
            'ipk' => 'ipk',
            'kota' => 'kota',
            'mku' => 'mata kuliah umum',
            'wajib_pilihan' => 'mata kuliah wajib pilihan',
            'pilihan' => 'mata kuliah pilihan',
        ];

        $restored = 0;
        $skipped = 0;

        DB::transaction(function () use ($statusMap, $ruleSuffixToLabel, &$restored, &$skipped): void {
            $applications = YudisiumApplication::query()
                ->with(['student', 'fulfillments.rule'])
                ->get();

            foreach ($applications as $application) {
                $candidate = YudisiumCandidate::query()
                    ->where('period_id', $application->period_id)
                    ->where('student_id', $application->student_id)
                    ->where('eligibility_status', 'eligible_source')
                    ->first();

                if (!$candidate) {
                    continue;
                }

                $snapshotItems = collect(data_get($candidate->eligibility_snapshot, 'items', []));
                if ($snapshotItems->isEmpty()) {
                    $skipped++;
                    continue;
                }

                foreach ($application->fulfillments as $fulfillment) {
                    $rule = $fulfillment->rule;
                    if (!$rule || $rule->requirement_type !== 'academic') {
                        continue;
                    }

                    $suffix = str($rule->requirement_key)->afterLast('-')->toString();
                    $expectedLabel = $ruleSuffixToLabel[$suffix] ?? null;
                    if (!$expectedLabel) {
                        continue;
                    }

                    $sourceItem = $snapshotItems->first(function ($item) use ($expectedLabel): bool {
                        return str($item['label'] ?? '')->lower()->squish()->toString() === $expectedLabel;
                    });

                    if (!$sourceItem || !isset($statusMap[$sourceItem['status'] ?? ''])) {
                        continue;
                    }

                    $fulfillment->update([
                        'eligibility_status' => $statusMap[$sourceItem['status']],
                        'note' => $sourceItem['detail'] ?? 'Dipulihkan dari snapshot sumber kandidat.',
                        'updated_by' => null,
                        'updated_at_status' => now(),
                    ]);
                    $restored++;
                }
            }
        });

        $this->command?->info("Pemulihan status akademik selesai: {$restored} aturan dipulihkan; {$skipped} snapshot kosong dilewati.");
        $this->command?->line('Status dokumen POB/sertifikat tidak diubah oleh seeder ini.');
        $this->command?->warn('Hanya status akademik yang memiliki snapshot kandidat eligible_source yang dipulihkan. Data lain tidak ditebak.');
    }
}
