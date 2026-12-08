<?php

namespace Database\Seeders;

use App\Models\ApplicationLog;
use App\Models\Program;
use App\Models\RequirementFulfillment;
use App\Models\RequirementRule;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\User;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Adds one clearly fictional Sistem Informasi student for local upload/workflow testing.
 * Academic checklist values are demo fixtures, not official transcript records.
 * Idempotent: re-running this seeder does not create duplicate accounts/applications.
 */
class AddEligibleSistemInformasiDemoStudentSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $program = Program::where('code', 'SIF')->first();
            if (!$program) {
                $this->command?->error('Program Sistem Informasi (SIF) tidak ditemukan. Jalankan migration dan DatabaseSeeder terlebih dahulu.');
                return;
            }

            $period = YudisiumPeriod::where('is_active', true)->orderByDesc('id')->first();
            if (!$period) {
                $period = YudisiumPeriod::updateOrCreate(['code' => 'PROTOTYPE-2026-2'], [
                    'name' => 'Periode Prototype Yudisium 2026-2',
                    'opens_at' => now()->toDateString(),
                    'closes_at' => null,
                    'is_active' => true,
                ]);
            }

            $username = 'DEMO-SIF-001';
            $user = User::updateOrCreate(['username' => $username], [
                'name' => 'Mahasiswa Demo Sistem Informasi',
                'email' => 'demo.sif.001@demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'mahasiswa',
                'program_id' => $program->id,
                'unit_id' => null,
                'must_change_password' => false,
                'is_active' => true,
            ]);

            $advisor = User::query()
                ->where('role', 'dosen_pa')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            $student = Student::updateOrCreate(['nim' => $username], [
                'user_id' => $user->id,
                'name' => 'Mahasiswa Demo Sistem Informasi',
                'program_id' => $program->id,
                'advisor_user_id' => $advisor?->id,
                'advisor_name' => $advisor?->name ?? 'Belum ditetapkan',
                'program_type' => 'Sarjana',
                'study_system' => 'REG',
                'gender' => null,
                'birth_info' => null,
                'intake_myupj' => 'SIMULASI',
                'total_sks' => 146,
                'gpa' => 3.50,
                'study_semesters' => 8,
                'grade_below_b_minus' => false,
                'graduation_predicate' => 'Sangat Memuaskan',
                'jsdp_points' => 0,
                'historical_status' => 'Eligible (Simulasi)',
                'legacy_snapshot' => [
                    'is_simulation' => true,
                    'prototype_cohort' => true,
                    'prototype_period' => $period->code,
                    'eligibility_note' => 'Akun fiktif untuk pengujian unggah dokumen dan alur verifikasi. Nilai akademik serta checklist KOTA/MKU/wajib/pilihan adalah data simulasi, bukan data akademik resmi.',
                    'academic_fixture' => [
                        'total_sks' => 146,
                        'gpa' => 3.50,
                        'kota_groups_passed' => 5,
                        'kota_sks' => 20,
                        'mku_passed' => true,
                        'wajib_pilihan_passed' => true,
                        'pilihan_passed' => true,
                    ],
                ],
            ]);

            $application = YudisiumApplication::updateOrCreate(
                ['student_id' => $student->id, 'period_id' => $period->id],
                [
                    'status' => 'draft',
                    'student_note' => 'AKUN DEMO: persyaratan akademik simulasi ditandai terpenuhi. Silakan unggah POB Tugas Akhir dan sertifikat untuk menguji alur pengajuan.',
                    'return_note' => null,
                    'submitted_at' => null,
                ]
            );

            $candidate = YudisiumCandidate::updateOrCreate(
                ['period_id' => $period->id, 'nim' => $username],
                [
                    'batch_id' => null,
                    'program_id' => $program->id,
                    'student_id' => $student->id,
                    'application_id' => $application->id,
                    'student_name' => $student->name,
                    'eligibility_status' => 'eligible_source',
                    'eligibility_snapshot' => [
                        'source' => 'local_demo_fixture',
                        'is_simulation' => true,
                        'summary' => 'ELIGIBLE SIMULASI — mahasiswa demo Sistem Informasi dapat mengunggah POB dan sertifikat untuk pengujian.',
                        'items' => [
                            ['label' => 'Total SKS', 'status' => 'passed', 'detail' => '146 SKS (simulasi).'],
                            ['label' => 'IPK', 'status' => 'passed', 'detail' => '3.50 (simulasi).'],
                            ['label' => 'KOTA', 'status' => 'passed', 'detail' => '5 rumpun dan 20 SKS (simulasi).'],
                            ['label' => 'Mata Kuliah Umum', 'status' => 'passed', 'detail' => 'Empat MKU ditandai selesai untuk demo (simulasi).'],
                            ['label' => 'Mata Kuliah Wajib Pilihan', 'status' => 'passed', 'detail' => 'Terpenuhi untuk demo (simulasi).'],
                            ['label' => 'Mata Kuliah Pilihan', 'status' => 'passed', 'detail' => 'Terpenuhi untuk demo (simulasi).'],
                        ],
                        'remaining_documents' => ['pob_ta', 'certificate'],
                        'limitations' => 'Seluruh identitas dan data akademik akun ini fiktif untuk pengujian lokal; bukan data mahasiswa atau transkrip resmi.',
                    ],
                    'source_row' => null,
                    'imported_at' => now(),
                ]
            );

            $rules = RequirementRule::where('is_active', true)
                ->where(function ($query) use ($program): void {
                    $query->whereNull('program_id')->orWhere('program_id', $program->id);
                })->get();

            foreach ($rules as $rule) {
                $isAcademic = $rule->requirement_type === 'academic';
                RequirementFulfillment::updateOrCreate(
                    ['application_id' => $application->id, 'requirement_rule_id' => $rule->id],
                    [
                        'eligibility_status' => $isAcademic ? 'terpenuhi' : 'belum_terpenuhi',
                        'note' => $isAcademic
                            ? 'SIMULASI: persyaratan akademik ditandai terpenuhi untuk pengujian, bukan transkrip resmi.'
                            : 'Dokumen belum diunggah. Silakan unggah berkas untuk pengujian.',
                        'updated_at_status' => now(),
                    ]
                );
            }

            foreach (Unit::all() as $unit) {
                UnitApproval::firstOrCreate(
                    ['application_id' => $application->id, 'unit_id' => $unit->id],
                    ['status' => 'pending']
                );
            }

            ApplicationLog::firstOrCreate(
                ['application_id' => $application->id, 'action' => 'demo_eligible_student_created'],
                [
                    'actor_id' => User::where('username', 'tim_ict')->value('id'),
                    'from_status' => null,
                    'to_status' => 'draft',
                    'description' => 'Akun mahasiswa demo Sistem Informasi dibuat untuk menguji unggah POB/sertifikat dan alur verifikasi. Data akademik merupakan simulasi.',
                ]
            );

            $this->command?->info('Mahasiswa demo Sistem Informasi berhasil disiapkan.');
            $this->command?->line('NIM / Username: '.$username);
            $this->command?->line('Password awal: password');
            $this->command?->line('Total SKS: 146 (simulasi) | IPK: 3.50 (simulasi)');
            $this->command?->line('Status: Eligible simulasi; POB dan sertifikat menunggu unggahan.');
            $this->command?->line('Periode: '.$period->code.' | Kandidat ID: '.$candidate->id.' | Pengajuan ID: '.$application->id);
            $this->command?->warn('Akun ini fiktif untuk testing lokal, bukan data mahasiswa resmi.');
        });
    }
}
