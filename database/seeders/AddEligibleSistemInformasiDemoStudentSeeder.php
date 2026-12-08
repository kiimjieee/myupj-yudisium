<?php

namespace Database\Seeders;

use App\Models\AcademicData;
use App\Models\ApplicationLog;
use App\Models\Program;
use App\Models\RequirementFulfillment;
use App\Models\RequirementRule;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\User;
use App\Models\UserRole;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Adds one clearly-labelled synthetic student for local workflow testing.
 * Academic checklist values are demo fixtures, NOT official transcript data.
 * Safe to re-run: it does not create duplicate accounts, applications,
 * unit approvals, or fulfillments, and it does not reset existing uploads.
 */
class AddEligibleSistemInformasiDemoStudentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['users', 'programs', 'students', 'yudisium_periods', 'requirement_rules', 'requirement_fulfillments', 'yudisium_candidates'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->command?->error("Tabel {$table} belum ada. Jalankan migration project terlebih dahulu.");
                return;
            }
        }

        DB::transaction(function (): void {
            $program = Program::where('code', 'SIF')->first();
            if (! $program) {
                $this->command?->error('Program Sistem Informasi (SIF) belum ada. Pastikan DatabaseSeeder sudah dijalankan.');
                return;
            }

            $period = YudisiumPeriod::where('code', 'PROTOTYPE-2026-2')->first()
                ?? YudisiumPeriod::where('is_active', true)->first();

            if (! $period) {
                $period = YudisiumPeriod::create([
                    'code' => 'PROTOTYPE-2026-2',
                    'name' => 'Periode Prototype Yudisium 2026-2',
                    'opens_at' => now()->toDateString(),
                    'closes_at' => null,
                    'is_active' => true,
                ]);
            } elseif ($period->code === 'PROTOTYPE-2026-2' && ! $period->is_active) {
                // Re-open only the local prototype period so this demo can be submitted.
                $period->update(['is_active' => true, 'opens_at' => now()->toDateString(), 'closes_at' => null]);
            }

            $username = 'DEMO-SIF-001';
            $user = User::firstOrCreate(['username' => $username], [
                'name' => 'Mahasiswa Demo Sistem Informasi',
                'email' => 'demo.sif.001@student.demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'mahasiswa',
                'program_id' => $program->id,
                'unit_id' => null,
                'must_change_password' => false,
                'is_active' => true,
            ]);

            // Keep the demo identity and role correct if a previous attempt created it partially.
            $user->forceFill([
                'name' => 'Mahasiswa Demo Sistem Informasi',
                'role' => 'mahasiswa',
                'program_id' => $program->id,
                'unit_id' => null,
                'is_active' => true,
            ])->save();

            if (Schema::hasTable('user_roles')) {
                UserRole::firstOrCreate([
                    'user_id' => $user->id,
                    'role' => 'mahasiswa',
                    'program_id' => $program->id,
                    'unit_id' => null,
                ]);
            }

            // Link to an existing SIF Dosen PA when the source cohort has one.
            $advisorStudent = Student::where('program_id', $program->id)
                ->whereNotNull('advisor_user_id')
                ->whereNotNull('advisor_name')
                ->whereHas('advisor', fn ($q) => $q->where('is_active', true)
                    ->whereHas('roleAssignments', fn ($roles) => $roles->where('role', 'dosen_pa')))
                ->orderBy('nim')
                ->first();
            $advisorUser = $advisorStudent?->advisor;
            if (!$advisorUser || !$advisorUser->is_active || !$advisorUser->roleAssignments()->where('role', 'dosen_pa')->exists()) {
                $advisorUser = User::where('is_active', true)
                    ->whereHas('roleAssignments', fn ($q) => $q->where('role', 'dosen_pa'))
                    ->orderBy('name')->first();
            }
            $advisorId = $advisorUser?->id;
            $advisorName = $advisorUser?->name ?? 'Belum ditetapkan';
            if (!$advisorId) {
                $this->command?->warn('Belum ada Dosen PA aktif. Jalankan DatabaseSeeder/RoleAndLecturerSetupSeeder sebelum menguji antrean Dosen PA.');
            }

            $student = Student::updateOrCreate(['nim' => $username], [
                'user_id' => $user->id,
                'name' => 'Mahasiswa Demo Sistem Informasi',
                'program_id' => $program->id,
                'advisor_user_id' => $advisorId,
                'advisor_name' => $advisorName,
                'program_type' => 'Sarjana',
                'study_system' => 'Reguler',
                'total_sks' => 146,
                'gpa' => 3.50,
                'study_semesters' => 8,
                'grade_below_b_minus' => false,
                'graduation_predicate' => 'Sangat Memuaskan (SIMULASI)',
                'historical_status' => 'SIMULASI',
                'legacy_snapshot' => [
                    'source' => 'Data dummy yang dibuat khusus untuk pengujian aplikasi',
                    'is_simulation' => true,
                    'note' => 'Identitas dan seluruh nilai akademik pada akun ini fiktif; bukan berasal dari workbook atau data resmi UPJ.',
                    'total_sks' => 146,
                    'gpa' => 3.50,
                    'kota' => 'SIMULASI - 5 rumpun / 20 SKS',
                    'mku' => 'SIMULASI - lengkap',
                    'wajib_pilihan' => 'SIMULASI - lengkap',
                    'pilihan' => 'SIMULASI - lengkap',
                ],
            ]);

            AcademicData::firstOrCreate(
                ['student_id' => $student->id, 'period_id' => $period->id],
                [
                    'total_sks' => 146,
                    'grade_summary' => ['gpa' => 3.50, 'source' => 'SIMULASI DEMO'],
                    'course_summary' => [
                        'kota' => ['passed' => true, 'groups' => 5, 'credits' => 20, 'simulation' => true],
                        'mku' => ['passed' => true, 'courses' => 4, 'simulation' => true],
                        'wajib_pilihan' => ['passed' => true, 'courses' => 1, 'simulation' => true],
                        'pilihan' => ['passed' => true, 'courses' => 1, 'simulation' => true],
                    ],
                    'source_data' => 'SIMULASI DEMO - bukan transkrip resmi',
                    'synced_at' => now(),
                ]
            );

            $application = YudisiumApplication::firstOrCreate(
                ['student_id' => $student->id, 'period_id' => $period->id],
                [
                    'status' => 'draft',
                    'student_note' => 'AKUN DEMO: checklist akademik merupakan simulasi. Silakan unggah POB dan sertifikat untuk menguji alur pengajuan.',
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
                    'eligibility_status' => 'eligible',
                    'eligibility_snapshot' => [
                        'source' => 'manual_demo_fixture',
                        'is_simulation' => true,
                        'summary' => 'ELIGIBLE DEMO - siap untuk pengujian unggah dokumen dan alur verifikasi.',
                        'items' => [
                            ['label' => 'Total SKS', 'status' => 'passed', 'detail' => '146 SKS (SIMULASI)'],
                            ['label' => 'IPK', 'status' => 'passed', 'detail' => '3.50 (SIMULASI)'],
                            ['label' => 'KOTA', 'status' => 'passed', 'detail' => '5 rumpun / 20 SKS (SIMULASI)'],
                            ['label' => 'Mata Kuliah Umum', 'status' => 'passed', 'detail' => 'Lengkap (SIMULASI)'],
                            ['label' => 'Mata Kuliah Wajib Pilihan', 'status' => 'passed', 'detail' => 'Lengkap (SIMULASI)'],
                            ['label' => 'Mata Kuliah Pilihan', 'status' => 'passed', 'detail' => 'Lengkap (SIMULASI)'],
                        ],
                        'remaining_documents' => ['POB / bukti penyelesaian tugas akhir', 'Sertifikat'],
                        'limitations' => 'Seluruh nilai ini fiktif untuk uji fungsi aplikasi; bukan catatan akademik resmi.',
                    ],
                    'source_row' => null,
                    'imported_at' => now(),
                ]
            );

            // Ensure the candidate points to the current student's draft without touching its status.
            if ((int) $candidate->application_id !== (int) $application->id) {
                $candidate->update(['application_id' => $application->id]);
            }

            // Use the three active prototype units. Do not recreate or reset existing decisions.
            foreach (Unit::whereIn('code', ['KEUANGAN', 'UMUM', 'BIRO_PENDIDIKAN'])->get() as $unit) {
                UnitApproval::firstOrCreate(
                    ['application_id' => $application->id, 'unit_id' => $unit->id],
                    ['status' => 'pending']
                );
            }

            $requirements = [
                ['key' => 'total_sks', 'name' => 'Total SKS', 'type' => 'academic', 'document_type' => null],
                ['key' => 'ipk', 'name' => 'IPK', 'type' => 'academic', 'document_type' => null],
                ['key' => 'kota', 'name' => 'KOTA', 'type' => 'academic', 'document_type' => null],
                ['key' => 'mku', 'name' => 'Mata Kuliah Umum', 'type' => 'academic', 'document_type' => null],
                ['key' => 'wajib_pilihan', 'name' => 'Mata Kuliah Wajib Pilihan', 'type' => 'academic', 'document_type' => null],
                ['key' => 'pilihan', 'name' => 'Mata Kuliah Pilihan', 'type' => 'academic', 'document_type' => null],
                ['key' => 'pob_ta', 'name' => 'POB / Bukti Penyelesaian Tugas Akhir', 'type' => 'document', 'document_type' => 'pob_ta'],
                ['key' => 'certificate', 'name' => 'Sertifikat', 'type' => 'document', 'document_type' => 'certificate'],
            ];

            foreach ($requirements as $item) {
                $rule = RequirementRule::firstOrCreate(
                    ['requirement_key' => 'SIF-'.$item['key']],
                    [
                        'program_id' => $program->id,
                        'specialization' => null,
                        'name' => $item['name'],
                        'condition_text' => 'Persyaratan prototype untuk pengujian aplikasi.',
                        'document_format' => 'PDF/JPG',
                        'max_size_mb' => 5.0,
                        'requirement_type' => $item['type'],
                        'document_type' => $item['document_type'],
                        'is_required' => true,
                        'is_active' => true,
                        'rule_config' => null,
                    ]
                );

                RequirementFulfillment::firstOrCreate(
                    ['application_id' => $application->id, 'requirement_rule_id' => $rule->id],
                    [
                        'eligibility_status' => $item['type'] === 'academic' ? 'terpenuhi' : 'belum_terpenuhi',
                        'note' => $item['type'] === 'academic'
                            ? 'SIMULASI DEMO - bukan data transkrip resmi.'
                            : 'Dokumen demo belum diunggah.',
                        'updated_at_status' => now(),
                    ]
                );
            }

            if ($application->wasRecentlyCreated) {
                ApplicationLog::create([
                    'application_id' => $application->id,
                    'actor_id' => $user->id,
                    'action' => 'demo_student_created',
                    'from_status' => null,
                    'to_status' => 'draft',
                    'description' => 'Akun mahasiswa demo Sistem Informasi dibuat untuk menguji unggah POB/sertifikat dan alur verifikasi. Semua data akademik adalah simulasi.',
                ]);
            }

            $this->command?->info('Mahasiswa demo Sistem Informasi tersedia.');
            $this->command?->line('NIM/username: DEMO-SIF-001');
            $this->command?->line('Password: password');
            $this->command?->line('SKS/IPK: 146 / 3.50 (SIMULASI). Draft pengajuan siap untuk unggah dokumen.');
            $this->command?->line('Dosen PA pengujian: '.($advisorUser?->name ?? 'Belum ditetapkan').' · Username: '.($advisorUser?->username ?? '—'));
            $this->command?->warn('Data akun dan seluruh nilai akademik DEMO-SIF-001 bersifat fiktif untuk pengujian, bukan data resmi kampus.');
        });
    }
}
