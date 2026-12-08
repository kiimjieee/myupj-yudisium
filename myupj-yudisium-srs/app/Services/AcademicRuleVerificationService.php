<?php

namespace App\Services;

use App\Models\AcademicRule;

/**
 * Shared rules for the official academic cross-check performed by Biro Pendidikan.
 * The application intentionally receives the checked values manually until the
 * campus SIAKAD integration is available.
 */
class AcademicRuleVerificationService
{
    public function hasKotaRequirement(AcademicRule $rule): bool
    {
        return (int) ($rule->kota_group_count ?? 0) > 0
            || (int) ($rule->kota_min_sks ?? 0) > 0;
    }

    public function validationRules(AcademicRule $rule, bool $isApproval): array
    {
        $required = $isApproval ? 'required' : 'nullable';
        $rules = [
            'review_data.official_study_semesters' => [$required, 'nullable', 'integer', 'min:0', 'max:40'],
            'review_data.official_predicate' => ['nullable', 'string', 'max:100'],
            'review_data.thesis_completion_status' => [$required, 'nullable', 'in:complete,incomplete'],
            'review_data.krs_status' => [$required, 'nullable', 'in:clear,issue,not_applicable'],
            'review_data.profession_rule_confirmed' => ['nullable', 'in:yes,no'],
            'review_data.profession_rule_note' => ['nullable', 'string', 'max:1000'],
        ];

        if ($rule->min_sks !== null) {
            $rules['review_data.official_total_sks'] = [$required, 'nullable', 'integer', 'min:0', 'max:300'];
        } else {
            $rules['review_data.official_total_sks'] = ['nullable', 'integer', 'min:0', 'max:300'];
        }

        if ($rule->min_gpa !== null) {
            $rules['review_data.official_gpa'] = [$required, 'nullable', 'numeric', 'min:0', 'max:4'];
        } else {
            $rules['review_data.official_gpa'] = ['nullable', 'numeric', 'min:0', 'max:4'];
        }

        if ($this->hasKotaRequirement($rule)) {
            $rules['review_data.kota_status'] = [$required, 'nullable', 'in:complete,not_applicable'];
            $rules['review_data.kota_sks'] = [$required, 'nullable', 'numeric', 'min:0', 'max:300'];
            $groupCount = min(5, max(0, (int) $rule->kota_group_count));
            for ($number = 1; $number <= $groupCount; $number++) {
                $rules['review_data.kota_rumpun_'.$number] = [$required, 'nullable', 'in:yes,no'];
            }
        } else {
            $rules['review_data.kota_status'] = ['nullable', 'in:complete,not_applicable'];
            $rules['review_data.kota_sks'] = ['nullable', 'numeric', 'min:0', 'max:300'];
        }

        foreach ([
            'mku_complete' => (bool) $rule->require_mku,
            'wajib_pilihan_complete' => (bool) $rule->require_wajib_pilihan,
            'pilihan_complete' => (bool) $rule->require_pilihan,
        ] as $field => $enabled) {
            $rules['review_data.'.$field] = $enabled
                ? [$required, 'nullable', 'in:yes,no']
                : ['nullable', 'in:yes,no'];
        }

        foreach ([
            'wajib_pilihan_count' => (bool) $rule->require_wajib_pilihan,
            'pilihan_count' => (bool) $rule->require_pilihan,
        ] as $field => $enabled) {
            $rules['review_data.'.$field] = $enabled
                ? [$required, 'nullable', 'integer', 'min:0', 'max:30']
                : ['nullable', 'integer', 'min:0', 'max:30'];
        }

        return $rules;
    }

    /** @return array<int, string> */
    public function issues(AcademicRule $rule, array $data): array
    {
        $issues = [];

        if ($data['krs_status'] !== 'clear') {
            $issues[] = 'Status KRS terbaru harus dinyatakan CLEAR berdasarkan pemeriksaan SIAKAD.';
        }

        if ($data['thesis_completion_status'] !== 'complete') {
            $issues[] = 'Status penyelesaian tugas akhir belum dinyatakan selesai.';
        }

        if ($rule->min_sks !== null && (int) ($data['official_total_sks'] ?? -1) < (int) $rule->min_sks) {
            $issues[] = 'Total SKS resmi masih di bawah batas program ('.$rule->min_sks.' SKS).';
        }

        if ($rule->min_gpa !== null && (float) ($data['official_gpa'] ?? -1) < (float) $rule->min_gpa) {
            $issues[] = 'IPK resmi masih di bawah batas program ('.number_format((float) $rule->min_gpa, 2).').';
        }

        if ($this->hasKotaRequirement($rule)) {
            $requiredGroups = min(5, max(0, (int) ($rule->kota_group_count ?? 0)));
            $requiredCredits = (float) ($rule->kota_min_sks ?? 0);
            $actualGroups = (int) ($data['kota_group_count'] ?? 0);
            $actualCredits = (float) ($data['kota_sks'] ?? 0);

            if (($data['kota_status'] ?? null) !== 'complete'
                || $actualGroups < $requiredGroups
                || $actualCredits < $requiredCredits) {
                $issues[] = 'KOTA belum memenuhi aturan program: minimal '.$requiredGroups.' rumpun dan '.$requiredCredits.' SKS.';
            }
        }

        if ((bool) $rule->require_mku && ($data['mku_complete'] ?? null) !== 'yes') {
            $issues[] = 'Mata kuliah umum (MKU) belum dinyatakan lengkap sesuai aturan program.';
        }

        foreach ([
            'require_wajib_pilihan' => ['wajib_pilihan_complete', 'wajib_pilihan_count', 'wajib_pilihan_min_courses', 'Mata kuliah wajib pilihan'],
            'require_pilihan' => ['pilihan_complete', 'pilihan_count', 'pilihan_min_courses', 'Mata kuliah pilihan'],
        ] as $flag => [$completeField, $countField, $minimumField, $label]) {
            if (!(bool) $rule->{$flag}) {
                continue;
            }

            $minimum = max(0, (int) ($rule->{$minimumField} ?? 1));
            $actual = (int) ($data[$countField] ?? -1);
            if (($data[$completeField] ?? null) !== 'yes' || $actual < $minimum) {
                $issues[] = $label.' belum memenuhi minimal '.$minimum.' mata kuliah lulus yang ditetapkan program.';
            }
        }

        return $issues;
    }
}
