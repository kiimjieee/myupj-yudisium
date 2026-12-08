<?php

namespace Tests\Unit;

use App\Models\AcademicRule;
use App\Services\AcademicRuleVerificationService;
use Tests\TestCase;

class AcademicRuleVerificationServiceTest extends TestCase
{
    public function test_biro_verification_uses_program_rule_values_instead_of_fixed_sks_gpa_and_kota_values(): void
    {
        $rule = new AcademicRule();
        $rule->forceFill([
            'is_configured' => true,
            'min_sks' => 120,
            'min_gpa' => 2.50,
            'kota_group_count' => 3,
            'kota_min_sks' => 12,
            'require_mku' => true,
            'require_wajib_pilihan' => true,
            'wajib_pilihan_min_courses' => 2,
            'require_pilihan' => false,
        ]);

        $service = new AcademicRuleVerificationService();
        $issues = $service->issues($rule, [
            'krs_status' => 'clear',
            'thesis_completion_status' => 'complete',
            'official_total_sks' => 119,
            'official_gpa' => 2.40,
            'kota_status' => 'complete',
            'kota_group_count' => 2,
            'kota_sks' => 10,
            'mku_complete' => 'yes',
            'wajib_pilihan_complete' => 'yes',
            'wajib_pilihan_count' => 1,
        ]);

        $this->assertCount(4, $issues);
        $this->assertStringContainsString('120 SKS', $issues[0]);
        $this->assertStringContainsString('2.50', $issues[1]);
        $this->assertStringContainsString('3 rumpun', $issues[2]);
        $this->assertStringContainsString('minimal 2 mata kuliah', $issues[3]);
    }

    public function test_configured_program_rule_can_pass_with_its_own_thresholds(): void
    {
        $rule = new AcademicRule();
        $rule->forceFill([
            'is_configured' => true,
            'min_sks' => 120,
            'min_gpa' => 2.50,
            'kota_group_count' => 3,
            'kota_min_sks' => 12,
            'require_mku' => true,
            'require_wajib_pilihan' => true,
            'wajib_pilihan_min_courses' => 2,
            'require_pilihan' => false,
        ]);

        $issues = (new AcademicRuleVerificationService())->issues($rule, [
            'krs_status' => 'clear',
            'thesis_completion_status' => 'complete',
            'official_total_sks' => 120,
            'official_gpa' => 2.50,
            'kota_status' => 'complete',
            'kota_group_count' => 3,
            'kota_sks' => 12,
            'mku_complete' => 'yes',
            'wajib_pilihan_complete' => 'yes',
            'wajib_pilihan_count' => 2,
        ]);

        $this->assertSame([], $issues);
    }

    public function test_validation_fields_follow_configured_kota_group_count_and_optional_requirements(): void
    {
        $rule = new AcademicRule();
        $rule->forceFill([
            'min_sks' => 120,
            'min_gpa' => 2.50,
            'kota_group_count' => 3,
            'kota_min_sks' => 12,
            'require_mku' => true,
            'require_wajib_pilihan' => true,
            'wajib_pilihan_min_courses' => 2,
            'require_pilihan' => false,
        ]);

        $rules = (new AcademicRuleVerificationService())->validationRules($rule, true);

        $this->assertArrayHasKey('review_data.kota_rumpun_3', $rules);
        $this->assertArrayNotHasKey('review_data.kota_rumpun_4', $rules);
        $this->assertContains('required', $rules['review_data.mku_complete']);
        $this->assertContains('required', $rules['review_data.wajib_pilihan_complete']);
        $this->assertContains('required', $rules['review_data.wajib_pilihan_count']);
    }
}
