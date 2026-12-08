<?php

namespace App\Services;

use App\Models\Student;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;

class AcademicEligibilityService
{
    public function evaluate(Student $student, ?YudisiumApplication $application = null, bool $includeDocuments = true): array
    {
        $student->loadMissing(['program.academicRule', 'courseResults.course.kotaGroup', 'academicData']);
        $activePeriodId = YudisiumPeriod::where('is_active', true)->latest()->value('id');
        $academicSnapshot = $activePeriodId
            ? $student->academicData->firstWhere('period_id', $activePeriodId)
            : null;
        $academicSnapshot ??= $student->academicData->sortByDesc('synced_at')->first();
        $totalSks = $academicSnapshot?->total_sks ?? $student->total_sks;
        $gpa = data_get($academicSnapshot?->grade_summary, 'ipk', $student->gpa);

        // A source-confirmed candidate is an explicit, auditable confirmation by the
        // authorized preparer. Use its snapshot for the academic summary, but never
        // skip the current-cycle document checks. Biro Pendidikan still performs
        // its own detailed transcript/KOTA verification in the unit-review stage.
        $sourcePeriodId = $application?->period_id ?? $activePeriodId;
        if ($sourcePeriodId) {
            $sourceCandidate = YudisiumCandidate::query()
                ->where('period_id', $sourcePeriodId)
                ->where('student_id', $student->id)
                ->where('eligibility_status', 'eligible_source')
                ->first();

            if ($sourceCandidate) {
                $items = data_get($sourceCandidate->eligibility_snapshot, 'items', []);
                $items = collect($items)->map(fn ($item) => [
                    'label' => $item['label'] ?? 'Persyaratan akademik',
                    'status' => 'passed',
                    'detail' => $item['detail'] ?? 'Dikonfirmasi dari sumber eligible.',
                ])->values()->all();

                if ($includeDocuments) {
                    $items = array_merge($items, $this->documentRequirementItems($student, $application));
                }

                $passed = collect($items)->every(fn ($item) => $item['status'] === 'passed');
                return [
                    'passed' => $passed,
                    'items' => $items,
                    'configured' => true,
                    'summary' => $passed ? 'Kandidat dikonfirmasi dari sumber historis; dokumen periode ini juga sudah diperiksa.' : 'Kandidat sumber tersedia, tetapi dokumen periode ini belum lengkap.',
                ];
            }
        }

        $rule = $student->program?->academicRule;

        // The one synthetic SIF account has a deliberately labelled, structured
        // academic fixture. Evaluate that fixture directly instead of trying to
        // resolve official course-catalogue codes that do not exist in the workbook.
        // This exception is restricted to DEMO-SIF-001 and never changes real students.
        $isDedicatedDemoStudent = $student->nim === 'DEMO-SIF-001'
            && (bool) data_get($student->legacy_snapshot, 'is_simulation', false);

        if ($isDedicatedDemoStudent && $rule && $rule->is_configured) {
            $summary = $academicSnapshot?->course_summary ?? [];
            $demoItems = [];
            $addDemo = function (string $label, bool $passed, string $detail) use (&$demoItems): void {
                $demoItems[] = [
                    'label' => $label,
                    'status' => $passed ? 'passed' : 'failed',
                    'detail' => $detail.' (SIMULASI DEMO - bukan transkrip resmi).',
                ];
            };

            if ($rule->min_sks !== null) {
                $sksPassed = (int) $totalSks >= (int) $rule->min_sks;
                $addDemo('Total SKS', $sksPassed, (int) $totalSks.' dari minimal '.$rule->min_sks.' SKS.');
            }
            if ($rule->min_gpa !== null) {
                $gpaPassed = (float) $gpa >= (float) $rule->min_gpa;
                $addDemo('IPK', $gpaPassed, number_format((float) $gpa, 2).' dari minimal '.number_format((float) $rule->min_gpa, 2).'.');
            }

            if ($rule->kota_group_count !== null || $rule->kota_min_sks !== null) {
                $groups = (int) data_get($summary, 'kota.groups', 0);
                $credits = (int) data_get($summary, 'kota.credits', 0);
                $groupNeed = (int) ($rule->kota_group_count ?? 0);
                $creditNeed = (int) ($rule->kota_min_sks ?? 0);
                $kotaPassed = (bool) data_get($summary, 'kota.passed', false)
                    && $groups >= $groupNeed && $credits >= $creditNeed;
                $addDemo('KOTA: '.$groupNeed.' rumpun dan '.$creditNeed.' SKS', $kotaPassed, $groups.'/'.$groupNeed.' rumpun dan '.$credits.'/'.$creditNeed.' SKS.');
            }

            if ($rule->require_mku) {
                $mkuCourses = (int) data_get($summary, 'mku.courses', 0);
                $mkuPassed = (bool) data_get($summary, 'mku.passed', false) && $mkuCourses >= 4;
                $addDemo('Mata Kuliah Umum (4 MKU)', $mkuPassed, $mkuCourses.'/4 mata kuliah umum.');
            }

            if ($rule->require_wajib_pilihan) {
                $count = (int) data_get($summary, 'wajib_pilihan.courses', 0);
                $minimum = (int) ($rule->wajib_pilihan_min_courses ?? 1);
                $passed = (bool) data_get($summary, 'wajib_pilihan.passed', false) && $count >= $minimum;
                $addDemo('Mata Kuliah Wajib Pilihan', $passed, $count.' mata kuliah; minimal '.$minimum.'.');
            }

            if ($rule->require_pilihan) {
                $count = (int) data_get($summary, 'pilihan.courses', 0);
                $minimum = (int) ($rule->pilihan_min_courses ?? 1);
                $passed = (bool) data_get($summary, 'pilihan.passed', false) && $count >= $minimum;
                $addDemo('Mata Kuliah Pilihan', $passed, $count.' mata kuliah; minimal '.$minimum.'.');
            }

            if ($includeDocuments) {
                $demoItems = array_merge($demoItems, $this->documentRequirementItems($student, $application));
            }

            $demoPassed = collect($demoItems)->every(fn ($item) => $item['status'] === 'passed');
            return [
                'passed' => $demoPassed,
                'items' => $demoItems,
                'configured' => true,
                'simulation' => true,
                'summary' => $demoPassed
                    ? 'Persyaratan akademik simulasi terpenuhi; dokumen periode ini juga sudah diperiksa.'
                    : 'Masih ada persyaratan akademik atau dokumen simulasi yang belum terpenuhi.',
            ];
        }

        $items = [];
        $add = function (string $label, string $status, string $detail) use (&$items): void {
            $items[] = compact('label', 'status', 'detail');
        };

        if (!$rule || !$rule->is_configured) {
            $add('Aturan akademik program', 'pending', 'Belum dikonfigurasi oleh admin/prodi. Validasi otomatis belum dapat menentukan kelulusan program ini.');
            return ['passed' => false, 'items' => $items, 'summary' => 'Aturan program belum dikonfigurasi', 'configured' => false];
        }

        if ($rule->min_sks !== null) {
            $ok = $totalSks >= $rule->min_sks;
            $add('Total SKS', $ok ? 'passed' : 'failed', $totalSks.' dari minimal '.$rule->min_sks.' SKS.'.($academicSnapshot ? ' Sumber: '.$academicSnapshot->source_data.'.' : ' Menggunakan ringkasan master mahasiswa; snapshot MyUPJ belum diimpor.'));
        }
        if ($rule->min_gpa !== null) {
            $ok = (float) $gpa >= (float) $rule->min_gpa;
            $add('IPK', $ok ? 'passed' : 'failed', number_format((float) $gpa, 2).' dari minimal '.number_format((float) $rule->min_gpa, 2).'.'.($academicSnapshot ? ' Sumber: '.$academicSnapshot->source_data.'.' : ' Snapshot MyUPJ belum diimpor.'));
        }

        // Katalog berkode DEMO- hanya dipakai oleh mahasiswa simulasi agar tidak
        // mengubah hasil pemeriksaan mahasiswa dari data akademik biasa.
        $isDemoStudent = (bool) data_get($student->legacy_snapshot, 'is_demo', false);
        $passedResults = $student->courseResults->filter(function ($result) use ($isDemoStudent) {
            if ($result->completion_status !== 'lulus' || !$result->course || $result->course->is_placeholder) return false;
            $isDemoCourse = str_starts_with((string) $result->course->code, 'DEMO-');
            return $isDemoCourse === $isDemoStudent;
        })->unique('course_id')->values();
        if ($rule->kota_group_count !== null || $rule->kota_min_sks !== null) {
            $kota = $passedResults->filter(fn ($result) => $result->course->requirement_type === 'kota' && $result->course->kotaGroup && !$result->course->kotaGroup->is_placeholder);
            $groups = $kota->pluck('course.kota_group_id')->filter()->unique()->count();
            $credits = $kota->sum(fn ($result) => (int) $result->course->credits);
            $groupNeed = (int) ($rule->kota_group_count ?? 0);
            $creditNeed = (int) ($rule->kota_min_sks ?? 0);
            $ok = $groups >= $groupNeed && $credits >= $creditNeed;
            $add('KOTA: '.$groupNeed.' rumpun dan '.$creditNeed.' SKS', $ok ? 'passed' : 'failed', $groups.'/'.$groupNeed.' rumpun terpenuhi; '.$credits.'/'.$creditNeed.' SKS tercatat lulus. Periksa pemetaan katalog kurikulum.');
        }

        if ($rule->require_mku) {
            $requiredMkuQuery = \App\Models\Course::where('requirement_type', 'mku')->where('is_required', true)->where('is_placeholder', false);
            $isDemoStudent ? $requiredMkuQuery->where('code', 'like', 'DEMO-%') : $requiredMkuQuery->where('code', 'not like', 'DEMO-%');
            $requiredMku = $requiredMkuQuery->get();
            if ($requiredMku->isEmpty()) {
                $add('Mata kuliah umum (4 MKU)', 'pending', 'Kode mata kuliah MKU belum dipetakan ke katalog resmi.');
            } else {
                $doneIds = $passedResults->pluck('course_id')->all();
                $missing = $requiredMku->filter(fn ($course) => !in_array($course->id, $doneIds, true))->pluck('name')->all();
                $add('Mata kuliah umum (4 MKU)', count($missing) === 0 ? 'passed' : 'failed', count($missing) === 0 ? 'Seluruh MKU wajib sudah lulus.' : 'Belum terpenuhi: '.implode(', ', $missing).'.');
            }
        }
        foreach ([['require_wajib_pilihan','wajib_pilihan','Mata kuliah wajib pilihan','wajib_pilihan_min_courses'], ['require_pilihan','pilihan','Mata kuliah pilihan','pilihan_min_courses']] as [$ruleKey, $type, $label, $minKey]) {
            if ($rule->{$ruleKey}) {
                $mappedQuery = \App\Models\Course::where('requirement_type', $type)->where('is_placeholder', false);
                $isDemoStudent ? $mappedQuery->where('code', 'like', 'DEMO-%') : $mappedQuery->where('code', 'not like', 'DEMO-%');
                $mapped = $mappedQuery->exists();
                if (!$mapped) $add($label, 'pending', 'Katalog mata kuliah belum dipetakan oleh admin/prodi.');
                else {
                    $count = $passedResults->filter(fn ($result) => $result->course->requirement_type === $type)->pluck('course_id')->unique()->count();
                    $minimum = (int) ($rule->{$minKey} ?? 1);
                    $add($label, $count >= $minimum ? 'passed' : 'failed', $count.' mata kuliah lulus tercatat; minimal '.$minimum.' diperlukan.');
                }
            }
        }

        if ($includeDocuments) {
            $items = array_merge($items, $this->documentRequirementItems($student, $application));
        }

        $passed = collect($items)->every(fn ($item) => $item['status'] === 'passed');
        $pending = collect($items)->contains(fn ($item) => $item['status'] === 'pending');
        return [
            'passed' => $passed, 'items' => $items, 'configured' => true,
            'summary' => $passed ? 'Seluruh syarat terverifikasi' : ($pending ? 'Menunggu pemetaan / verifikasi' : 'Masih ada syarat yang belum terpenuhi'),
        ];
    }

    /**
     * Builds document status from configured RequirementRule records instead of
     * hard-coding document names. This follows AturanPersyaratan in the class diagram.
     */
    private function documentRequirementItems(Student $student, ?YudisiumApplication $application): array
    {
        $rules = \App\Models\RequirementRule::query()
            ->where('is_active', true)
            ->where('is_required', true)
            ->where('requirement_type', 'document')
            ->where(function ($query) use ($student) {
                $query->whereNull('program_id')->orWhere('program_id', $student->program_id);
            })
            ->where(function ($query) use ($student) {
                $query->whereNull('specialization')->orWhere('specialization', $student->specialization);
            })
            ->orderBy('name')
            ->get();

        if ($rules->isEmpty()) {
            return [[
                'label' => 'Aturan dokumen',
                'status' => 'pending',
                'detail' => 'Belum ada AturanPersyaratan dokumen aktif untuk program studi/peminatan ini. BP/Admin perlu mengaturnya.',
            ]];
        }

        if ($application) {
            $application->loadMissing('documents');
        }
        $documents = $application?->documents?->whereNotIn('review_status', ['replaced']) ?? collect();
        $items = [];
        foreach ($rules as $rule) {
            $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
            $matchingDocuments = $rule->document_type
                ? $documents->where('document_type', $rule->document_type)->values()
                : collect();
            $uploadedCount = $matchingDocuments->count();
            $approvedCount = $matchingDocuments->where('review_status', 'approved')->count();
            $rejectedCount = $matchingDocuments->where('review_status', 'rejected')->count();

            if ($uploadedCount === 0) {
                $status = 'failed';
                $detail = 'Belum ada dokumen (0/'.$requiredCount.').';
            } elseif ($approvedCount >= $requiredCount) {
                $status = 'passed';
                $detail = $approvedCount.' dari '.$requiredCount.' dokumen telah dinyatakan Valid.';
            } elseif ($rejectedCount > 0) {
                $status = 'failed';
                $detail = $approvedCount.'/'.$requiredCount.' dokumen valid; '.$rejectedCount.' dokumen perlu diperbaiki.';
            } else {
                $status = 'pending';
                $detail = $uploadedCount.'/'.$requiredCount.' dokumen diunggah; '.$approvedCount.' telah dinyatakan Valid dan sisanya menunggu pemeriksaan.';
            }

            $items[] = [
                'label' => $rule->name,
                'status' => $status,
                'detail' => $detail.' Format: '.$rule->document_format.'; ukuran maksimum per file: '.rtrim(rtrim((string) $rule->max_size_mb, '0'), '.').' MB.',
            ];
        }
        return $items;
    }

}
