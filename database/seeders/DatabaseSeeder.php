<?php

namespace Database\Seeders;

use App\Models\AcademicRule;
use App\Models\AcademicData;
use App\Models\RequirementRule;
use App\Models\Course;
use App\Models\KotaGroup;
use App\Models\Program;
use App\Models\Student;
use App\Models\Unit;
use App\Models\User;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumCandidateBatch;
use App\Models\YudisiumPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $programMap = [
            'ARS' => ['name' => 'Arsitektur', 'level' => 'sarjana'],
            'DKV' => ['name' => 'Desain Komunikasi Visual', 'level' => 'sarjana'],
            'DP' => ['name' => 'Desain Produk', 'level' => 'sarjana'],
            'INF' => ['name' => 'Informatika', 'level' => 'sarjana'],
            'SIF' => ['name' => 'Sistem Informasi', 'level' => 'sarjana'],
            'TSP' => ['name' => 'Teknik Sipil', 'level' => 'sarjana'],
            'PPAR' => ['name' => 'Pendidikan Profesi Arsitek', 'level' => 'profesi'],
        ];

        foreach ($programMap as $code => $data) {
            $program = Program::updateOrCreate(['code' => $code], [
                'name' => $data['name'],
                'degree_level' => $data['level'],
            ]);

            AcademicRule::updateOrCreate(['program_id' => $program->id], $data['level'] === 'sarjana' ? [
                'is_configured' => true,
                'min_sks' => 144,
                'min_gpa' => 2.00,
                'kota_group_count' => 5,
                'kota_min_sks' => 20,
                'require_mku' => true,
                'require_wajib_pilihan' => true,
                'wajib_pilihan_min_courses' => 1,
                'require_pilihan' => true,
                'pilihan_min_courses' => 1,
            ] : [
                'is_configured' => false,
                'min_sks' => null,
                'min_gpa' => null,
                'kota_group_count' => null,
                'kota_min_sks' => null,
                'require_mku' => true,
                'require_wajib_pilihan' => true,
                'wajib_pilihan_min_courses' => 1,
                'require_pilihan' => true,
                'pilihan_min_courses' => 1,
            ]);
        }

        // AturanPersyaratan: aturan dibuat per program studi dan tetap dapat diubah BP/Admin.
        foreach (Program::all() as $program) {
            $ruleRows = [
                ['key'=>'total_sks','name'=>'Total SKS','condition'=>'Memenuhi minimum SKS sesuai ketentuan program studi.','type'=>'academic','doc'=>null],
                ['key'=>'ipk','name'=>'IPK','condition'=>'Memenuhi IPK minimum sesuai ketentuan program studi.','type'=>'academic','doc'=>null],
                ['key'=>'kota','name'=>'KOTA','condition'=>'Memenuhi jumlah rumpun dan SKS KOTA sesuai kurikulum program.','type'=>'academic','doc'=>null],
                ['key'=>'mku','name'=>'Mata Kuliah Umum','condition'=>'Bahasa Indonesia, Kewirausahaan, Pembangunan Berkelanjutan, dan Agama.','type'=>'academic','doc'=>null],
                ['key'=>'wajib_pilihan','name'=>'Mata Kuliah Wajib Pilihan','condition'=>'Memenuhi mata kuliah wajib pilihan sesuai peminatan/kurikulum.','type'=>'academic','doc'=>null],
                ['key'=>'pilihan','name'=>'Mata Kuliah Pilihan','condition'=>'Memenuhi mata kuliah pilihan sesuai kurikulum.','type'=>'academic','doc'=>null],
                ['key'=>'pob_ta','name'=>'POB / Bukti Penyelesaian Tugas Akhir','condition'=>'Unggah dokumen bukti penyelesaian sesuai POB yang berlaku.','type'=>'document','doc'=>'pob_ta'],
                ['key'=>'certificate','name'=>'Sertifikat','condition'=>'Unggah sertifikat yang diwajibkan pada periode berjalan.','type'=>'document','doc'=>'certificate'],
            ];
            foreach ($ruleRows as $rule) {
                RequirementRule::updateOrCreate(['requirement_key'=>$program->code.'-'.$rule['key']], [
                    'program_id'=>$program->id,
                    'specialization'=>null,
                    'name'=>$rule['name'],
                    'condition_text'=>$rule['condition'],
                    'document_format'=>'PDF/JPG',
                    'max_size_mb'=>5.0,
                    'requirement_type'=>$rule['type'],
                    'document_type'=>$rule['doc'],
                    'is_required'=>true,
                    'is_active'=>true,
                    'rule_config'=>null,
                ]);
            }
        }

        $unitMap = [
            'KEUANGAN' => ['name' => 'Biro Keuangan', 'description' => 'Memeriksa billing per mahasiswa: tagihan pendidikan, biaya yudisium, denda, kewajiban lain, dan status lunas.'],
            'BIRO_PENDIDIKAN' => ['name' => 'Biro Pendidikan', 'description' => 'Memeriksa transkrip dan riwayat studi, SKS, IPK, nilai, KRS, KOTA, MKU, mata kuliah wajib/pilihan, dan status tugas akhir.'],
            'UMUM' => ['name' => 'Biro Umum', 'description' => 'Memeriksa identitas, biodata, administrasi umum, dan kelengkapan dokumen pendukung.'],
        ];

        $units = [];
        foreach ($unitMap as $code => $data) {
            $units[$code] = Unit::updateOrCreate(['code' => $code], $data);
        }

        foreach (range(1, 5) as $i) {
            KotaGroup::updateOrCreate(['code' => 'KOTA-'.$i], [
                'name' => 'Rumpun KOTA '.$i.' (sesuaikan dengan kurikulum resmi)',
                'is_placeholder' => true,
            ]);
        }

        // Placeholder katalog belum dianggap sebagai transkrip resmi.
        foreach (range(1, 5) as $i) {
            $group = KotaGroup::where('code', 'KOTA-'.$i)->first();
            Course::updateOrCreate(['code' => 'KOTA-'.$i.'-MAP'], [
                'name' => 'Katalog KOTA rumpun '.$i.' - perlu dipetakan',
                'requirement_type' => 'kota',
                'kota_group_id' => $group->id,
                'credits' => 0,
                'is_required' => false,
                'is_placeholder' => true,
            ]);
        }

        foreach ([
            'MKU-BI' => 'Bahasa Indonesia',
            'MKU-KEW' => 'Kewirausahaan',
            'MKU-PB' => 'Pembangunan Berkelanjutan',
            'MKU-AGAMA' => 'Agama',
            'WKP-MAP' => 'Pemetaan mata kuliah wajib pilihan',
            'PIL-MAP' => 'Pemetaan mata kuliah pilihan',
        ] as $code => $name) {
            Course::updateOrCreate(['code' => $code], [
                'name' => $name.' - perlu kode kurikulum resmi',
                'requirement_type' => str_starts_with($code, 'MKU-') ? 'mku' : (str_starts_with($code, 'WKP-') ? 'wajib_pilihan' : 'pilihan'),
                'kota_group_id' => null,
                'credits' => 0,
                'is_required' => str_starts_with($code, 'MKU-'),
                'is_placeholder' => true,
            ]);
        }

        $sourcePath = __DIR__.'/data/calon_yudisium_2025_2.json';
        $allRecords = json_decode(file_get_contents($sourcePath), true, 512, JSON_THROW_ON_ERROR);
        // Prototype cap: maximum ten real source rows per program. PPAR only has
        // three source students, so no invented identities are added for that program.
        $records = collect($allRecords)
            ->groupBy('program_code')
            ->flatMap(fn ($group) => $group->take(10))
            ->values()
            ->all();
        $keepNims = array_map(fn ($row) => (string) $row['nim'], $records);

        // Remove the old local prototype data before rebuilding the small sample.
        // This seeder is intended for a dummy database, not a production database.
        $oldPeriodIds = YudisiumPeriod::whereIn('code', ['SIM-APPROVAL-2026-V2', 'DEMO-2026-2', 'PROTOTYPE-2026-2'])->pluck('id');
        if ($oldPeriodIds->isNotEmpty()) {
            YudisiumApplication::whereIn('period_id', $oldPeriodIds)->delete();
            YudisiumCandidate::whereIn('period_id', $oldPeriodIds)->delete();
            YudisiumCandidateBatch::whereIn('period_id', $oldPeriodIds)->delete();
        }

        $studentsToRemove = Student::with('user')->whereNotIn('nim', $keepNims)->get();
        foreach ($studentsToRemove as $oldStudent) {
            $studentUser = $oldStudent->user;
            if ($studentUser && $studentUser->role === 'mahasiswa') {
                $studentUser->delete(); // The related student and applications cascade.
            } else {
                $oldStudent->delete();
            }
        }
        User::where('role', 'mahasiswa')->whereNotIn('username', $keepNims)->delete();
        YudisiumCandidate::whereNotIn('nim', $keepNims)->delete();

        YudisiumPeriod::updateOrCreate(['code' => '2025-2'], [
            'name' => 'Yudisium 2025-2 (periode sumber workbook)',
            'is_active' => false,
            'opens_at' => '2025-01-01',
            'closes_at' => null,
        ]);
        YudisiumPeriod::where('code', '!=', 'PROTOTYPE-2026-2')->update(['is_active' => false]);

        // Keep the existing root role slug so existing authorization stays intact,
        // while changing the visible account identity to Tim ICT.
        $legacyAdmin = User::where('username', 'admin')->first();
        $existingTimIct = User::where('username', 'tim_ict')->first();
        if ($legacyAdmin && !$existingTimIct) {
            $legacyAdmin->update(['username' => 'tim_ict', 'name' => 'Tim ICT']);
        } elseif ($legacyAdmin && $existingTimIct) {
            $legacyAdmin->delete();
        }
        User::updateOrCreate(['username' => 'tim_ict'], [
            'name' => 'Tim ICT',
            'email' => 'tim.ict@demo.myupj.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'program_id' => null,
            'unit_id' => null,
            'must_change_password' => false,
        ]);

        foreach ($unitMap as $code => $data) {
            $unit = $units[$code];
            $username = 'admin_'.strtolower($code);
            User::updateOrCreate(['username' => $username], [
                'name' => 'Admin '.$data['name'],
                'email' => $username.'@demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'admin_unit',
                'program_id' => null,
                'unit_id' => $unit->id,
                'must_change_password' => false,
            ]);
        }

        foreach ($records as $row) {
            $program = Program::where('code', $row['program_code'])->first();
            if (!$program) {
                continue;
            }

            // Nama Dosen PA disimpan sebagai metadata sumber; akun login dan relasi dosen dibuat
            // setelah 63 mahasiswa sampel selesai dimuat oleh RoleAndLecturerSetupSeeder.
            $advisorName = trim((string) ($row['advisor_name'] ?? ''));
            $advisorId = null;

            $studentUser = User::updateOrCreate(['username' => (string) $row['nim']], [
                'name' => $row['name'],
                'email' => $row['nim'].'@student.demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'mahasiswa',
                'program_id' => $program->id,
                'unit_id' => null,
                'must_change_password' => false,
            ]);

            Student::updateOrCreate(['nim' => (string) $row['nim']], [
                'user_id' => $studentUser->id,
                'name' => $row['name'],
                'program_id' => $program->id,
                'advisor_user_id' => $advisorId,
                'advisor_name' => $advisorName ?: null,
                'program_type' => $row['program_type'],
                'study_system' => $row['study_system'],
                'gender' => $row['gender'],
                'birth_info' => $row['birth_info'],
                'intake_myupj' => $row['intake_myupj'],
                'total_sks' => $row['total_sks'],
                'gpa' => $row['gpa'],
                'study_semesters' => $row['study_semesters'],
                'grade_below_b_minus' => $row['grade_below_b_minus'],
                'graduation_predicate' => $row['graduation_predicate'],
                'jsdp_points' => $row['jsdp_points'],
                'historical_status' => $row['historical_status'],
                'legacy_snapshot' => [
                    'source' => 'Calon Peserta Yudisium 2025-2 FTD.xlsx',
                    'source_sheet' => 'Data Calon Yudisium XXIV',
                    'source_row' => $row['source_row'],
                    'no' => $row['no'],
                    'legacy_checks' => $row['legacy_checks'],
                    'draft_ijazah_printed' => $row['draft_ijazah_printed'],
                    'draft_ijazah_checked' => $row['draft_ijazah_checked'],
                    'no_skl' => $row['no_skl'],
                    'draft_ijazah_revision' => $row['draft_ijazah_revision'],
                    'email_invitation_status' => $row['email_invitation_status'],
                    'historical_status' => $row['historical_status'],
                    'prototype_sample' => true,
                ],
            ]);
            $savedStudent = Student::where('nim', (string) $row['nim'])->first();
            AcademicData::updateOrCreate(
                ['student_id' => $savedStudent->id, 'period_id' => null],
                [
                    'total_sks' => (int) $row['total_sks'],
                    'grade_summary' => ['ipk' => $row['gpa'], 'predicate' => $row['graduation_predicate'] ?? null, 'below_b_minus' => $row['grade_below_b_minus'] ?? null],
                    'course_summary' => ['legacy_checks' => $row['legacy_checks'] ?? [], 'source_status' => $row['historical_status'] ?? null],
                    'source_data' => 'Workbook Calon Peserta Yudisium 2025-2 (snapshot historis)',
                    'synced_at' => now(),
                ]
            );
        }

        foreach (Program::all() as $program) {
            $sekprodiUsername = 'sekprodi_'.strtolower($program->code);
            User::updateOrCreate(['username' => $sekprodiUsername], [
                'name' => 'Sekprodi '.$program->name,
                'email' => $sekprodiUsername.'@demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'sekprodi',
                'program_id' => $program->id,
                'unit_id' => null,
                'must_change_password' => false,
            ]);

            $kaprodiUsername = 'kaprodi_'.strtolower($program->code);
            User::updateOrCreate(['username' => $kaprodiUsername], [
                'name' => 'Kaprodi '.$program->name,
                'email' => $kaprodiUsername.'@demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'kaprodi',
                'program_id' => $program->id,
                'unit_id' => null,
                'must_change_password' => false,
            ]);
        }

        User::updateOrCreate(['username'=>'fakultas_dekan'], [
            'name'=>'Fakultas / Dekan',
            'email'=>'fakultas.dekan@demo.myupj.test',
            'password'=>Hash::make('password'),
            'role'=>'fakultas',
            'program_id'=>null,
            'unit_id'=>null,
            'must_change_password'=>false,
        ]);

        $this->call(WorkbookApprovalSimulationSeeder::class);
        $this->call(RoleAndLecturerSetupSeeder::class);
    }
}
