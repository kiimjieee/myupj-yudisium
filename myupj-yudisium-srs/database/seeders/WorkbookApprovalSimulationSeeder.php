<?php

namespace Database\Seeders;

use App\Models\ApplicationLog;
use App\Models\Program;
use App\Models\RequirementRule;
use App\Models\RequirementFulfillment;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\User;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumCandidateBatch;
use App\Models\YudisiumPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Small local prototype cohort:
 * - maximum ten synthetic demo students per program (PPAR has three demo fixtures),
 * - five source-backed Sarjana students are marked eligible for demo purposes,
 * - those five receive an empty draft and must upload POB and certificate themselves.
 * KOTA/MKU/elective details in the five eligible snapshots are explicitly simulated;
 * they are not claimed to be official transcript records.
 */
class WorkbookApprovalSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $dataDirectory = __DIR__.'/data/';
        $sourcePath = $dataDirectory.'demo_students.json';
        $krsPath = $dataDirectory.'demo_krs_status.json';

        if (!is_file($sourcePath)) {
            $this->command?->error('Data mahasiswa demo sintetis tidak ditemukan: '.$sourcePath);
            return;
        }

        $allRecords = json_decode(file_get_contents($sourcePath), true, 512, JSON_THROW_ON_ERROR);
        $records = collect($allRecords)
            ->groupBy('program_code')
            ->flatMap(fn ($group) => $group->take(10))
            ->values()
            ->all();

        $krsRows = is_file($krsPath)
            ? json_decode(file_get_contents($krsPath), true, 512, JSON_THROW_ON_ERROR)
            : [];
        $krsByNim = [];
        foreach ($krsRows as $krsRow) {
            $krsByNim[(string) $krsRow['nim']] = $krsRow;
        }

        $timIct = User::updateOrCreate(['username' => 'tim_ict'], [
            'name' => 'Tim ICT',
            'email' => 'tim.ict@demo.myupj.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'program_id' => null,
            'unit_id' => null,
            'must_change_password' => false,
        ]);

        $unitDefinitions = [
            'KEUANGAN' => ['name' => 'Biro Keuangan', 'description' => 'Billing per mahasiswa, tagihan pendidikan, biaya yudisium, denda, kewajiban lain, dan status lunas.'],
            'BIRO_PENDIDIKAN' => ['name' => 'Biro Pendidikan', 'description' => 'Transkrip, riwayat studi, SKS, IPK, nilai, KRS, KOTA, MKU, wajib/pilihan, dan status tugas akhir.'],
            'UMUM' => ['name' => 'Biro Umum', 'description' => 'Identitas, biodata, administrasi umum, dan kelengkapan dokumen pendukung.'],
        ];

        $units = [];
        foreach ($unitDefinitions as $code => $definition) {
            $unit = Unit::updateOrCreate(['code' => $code], $definition);
            $units[$code] = $unit;
            $username = 'admin_'.strtolower($code);
            User::updateOrCreate(['username' => $username], [
                'name' => 'Admin '.$definition['name'],
                'email' => $username.'@demo.myupj.test',
                'password' => Hash::make('password'),
                'role' => 'admin_unit',
                'program_id' => null,
                'unit_id' => $unit->id,
                'must_change_password' => false,
            ]);
        }

        YudisiumPeriod::query()->update(['is_active' => false]);
        $period = YudisiumPeriod::updateOrCreate(['code' => 'PROTOTYPE-2026-2'], [
            'name' => 'Periode Prototype Yudisium 2026-2',
            'opens_at' => '2026-11-20',
            'closes_at' => null,
            'is_active' => true,
        ]);

        // Re-running this seeder refreshes only this prototype period.
        DB::transaction(function () use ($period) {
            YudisiumApplication::where('period_id', $period->id)->delete();
            YudisiumCandidate::where('period_id', $period->id)->delete();
            YudisiumCandidateBatch::where('period_id', $period->id)->delete();
        });

        // Lima akun berikut adalah identitas dummy. Seluruh nilai akademik, checklist,
        // KOTA/MKU/wajib-pilihan/pilihan, dan status KRS pada fixture adalah simulasi.
        $demoEligibleNims = [
            'DEMO-ARS-001', // Arsitektur (simulasi)
            'DEMO-DKV-001', // Desain Komunikasi Visual (simulasi)
            'DEMO-INF-001', // Informatika (simulasi)
            'DEMO-SIF-COHORT-001', // Sistem Informasi (simulasi)
            'DEMO-TSP-001', // Teknik Sipil (simulasi)
        ];

        $requiredFlags = ['ftd_pengesahan', 'prodi_abc', 'tlc', 'jcal', 'keuangan', 'skbp', 'kti_kp', 'kti_ta', 'pas_foto', 'umum'];
        $allUnits = collect($units)->values();
        $candidateCount = 0;
        $eligibleCount = 0;
        $draftCount = 0;
        $krsHoldCount = 0;

        $completeSourceRows = array_values(array_filter($records, function (array $row) use ($requiredFlags): bool {
            if (strtolower(trim((string) ($row['historical_status'] ?? ''))) !== 'lolos') {
                return false;
            }
            $checks = $row['legacy_checks'] ?? [];
            foreach ($requiredFlags as $key) {
                if (strtolower(trim((string) ($checks[$key] ?? ''))) !== 'v') {
                    return false;
                }
            }
            return true;
        }));

        $byProgram = [];
        foreach ($completeSourceRows as $row) {
            $byProgram[$row['program_code']][] = $row;
        }

        foreach ($byProgram as $programCode => $programRows) {
            $program = Program::where('code', $programCode)->first();
            if (!$program) {
                continue;
            }
            $eligibleForProgram = collect($programRows)->filter(fn ($row) => in_array((string) $row['nim'], $demoEligibleNims, true))->count();
            YudisiumCandidateBatch::create([
                'period_id' => $period->id,
                'program_id' => $program->id,
                'created_by' => $timIct->id,
                'source' => 'demo_synthetic_dataset',
                'verification_mode' => 'prototype',
                'original_filename' => 'Dataset Demo Sintetis Yudisium.json',
                'total_rows' => count($programRows),
                'matched_rows' => count($programRows),
                'eligible_rows' => $eligibleForProgram,
                'not_eligible_rows' => count($programRows) - $eligibleForProgram,
                'not_found_rows' => 0,
                'wrong_program_rows' => 0,
                'duplicate_rows' => 0,
            ]);
        }

        DB::transaction(function () use (
            $completeSourceRows,
            $krsByNim,
            $demoEligibleNims,
            $period,
            $units,
            $timIct,
            &$candidateCount,
            &$eligibleCount,
            &$draftCount,
            &$krsHoldCount
        ) {
            $batchesByProgram = YudisiumCandidateBatch::where('period_id', $period->id)->get()->keyBy(fn ($batch) => $batch->program_id);

            foreach ($completeSourceRows as $row) {
                $student = Student::with('user')->where('nim', (string) $row['nim'])->first();
                $program = Program::where('code', $row['program_code'])->first();
                if (!$student || !$program) {
                    continue;
                }

                $krsRecord = $krsByNim[(string) $row['nim']] ?? null;
                $krsStatus = trim((string) ($krsRecord['status_krs'] ?? 'Tidak tercantum'));
                $krsLower = strtolower($krsStatus);
                $isKrsBelum = $krsLower === 'belum';
                $isKrsSudah = $krsLower === 'sudah';
                $isSarjana = strtolower((string) $program->degree_level) === 'sarjana';
                $sourceBasePassed = strtolower((string) ($row['historical_status'] ?? '')) === 'lolos'
                    && collect($row['legacy_checks'] ?? [])->only([
                        'ftd_pengesahan', 'prodi_abc', 'tlc', 'jcal', 'keuangan', 'skbp', 'kti_kp', 'kti_ta', 'pas_foto', 'umum'
                    ])->every(fn ($value) => strtolower(trim((string) $value)) === 'v');
                $isDemoEligible = in_array((string) $row['nim'], $demoEligibleNims, true)
                    && $sourceBasePassed
                    && $isSarjana
                    && (int) $row['total_sks'] >= 144
                    && (float) $row['gpa'] >= 2.0
                    && $isKrsSudah;

                if ($isDemoEligible) {
                    $eligibilityStatus = 'eligible_source';
                    $summary = 'ELIGIBLE — DATA SIMULASI. Syarat akademik contoh telah dipenuhi; mahasiswa tinggal mengunggah POB Tugas Akhir dan sertifikat.';
                    $items = [
                        ['label' => 'Status historis dan checklist demo', 'status' => 'passed', 'detail' => 'SIMULASI: status Lolos dan 10/10 checklist contoh bertanda v.'],
                        ['label' => 'Total SKS', 'status' => 'passed', 'detail' => $row['total_sks'].' SKS; memenuhi batas Sarjana minimal 144 SKS (data simulasi).'],
                        ['label' => 'IPK', 'status' => 'passed', 'detail' => number_format((float) $row['gpa'], 2).' (data simulasi).'],
                        ['label' => 'Status KRS', 'status' => 'passed', 'detail' => 'SIMULASI: data contoh mencatat Sudah. Biro Pendidikan tetap harus memeriksa status terbaru pada sumber resmi.'],
                        ['label' => 'KOTA', 'status' => 'passed', 'detail' => 'SIMULASI: lima rumpun dan 20 SKS telah diset sebagai data contoh; bukan data transkrip resmi.'],
                        ['label' => 'Mata kuliah umum', 'status' => 'passed', 'detail' => 'SIMULASI: empat MKU (Bahasa Indonesia, Kewirausahaan, Pembangunan Berkelanjutan, Agama) dinyatakan lengkap untuk demo.'],
                        ['label' => 'Mata kuliah wajib pilihan', 'status' => 'passed', 'detail' => 'SIMULASI: minimal satu mata kuliah wajib pilihan dinyatakan lulus untuk demo.'],
                        ['label' => 'Mata kuliah pilihan', 'status' => 'passed', 'detail' => 'SIMULASI: minimal satu mata kuliah pilihan dinyatakan lulus untuk demo.'],
                    ];
                    $remainingDocuments = ['POB / bukti penyelesaian tugas akhir', 'Sertifikat'];
                    $eligibleCount++;
                } elseif ($isKrsBelum) {
                    $eligibilityStatus = 'needs_krs_verification';
                    $summary = 'Perlu klarifikasi KRS: dataset demo mencatat Belum.';
                    $items = [['label' => 'Status KRS', 'status' => 'failed', 'detail' => 'SIMULASI: status contoh Belum. Periksa status KRS terbaru pada sumber resmi.']];
                    $remainingDocuments = [];
                    $krsHoldCount++;
                } elseif (!$isSarjana) {
                    $eligibilityStatus = 'needs_rule_configuration';
                    $summary = 'Aturan program Profesi belum dikonfigurasi dari sumber resmi.';
                    $items = [['label' => 'Aturan program', 'status' => 'pending', 'detail' => 'Biro Pendidikan/Prodi perlu memasukkan aturan resmi program Profesi.']];
                    $remainingDocuments = [];
                } else {
                    $eligibilityStatus = 'needs_academic_verification';
                    $summary = 'Data akademik belum dikonfirmasi lengkap untuk periode prototype.';
                    $items = [
                        ['label' => 'Total SKS', 'status' => (int) $row['total_sks'] >= 144 ? 'passed' : 'failed', 'detail' => $row['total_sks'].' dari minimal 144 SKS (data simulasi).'],
                        ['label' => 'IPK', 'status' => (float) $row['gpa'] >= 2.0 ? 'passed' : 'failed', 'detail' => number_format((float) $row['gpa'], 2).' dari minimal 2,00 (data simulasi).'],
                        ['label' => 'Status KRS', 'status' => $isKrsSudah ? 'passed' : 'pending', 'detail' => $isKrsSudah ? 'Data demo mencatat Sudah; perlu konfirmasi pada sumber resmi untuk periode berjalan.' : 'Status KRS pada data demo belum Sudah; perlu cek sumber resmi.'],
                        ['label' => 'Transkrip, KOTA, MKU, wajib/pilihan', 'status' => 'pending', 'detail' => 'Rincian transkrip resmi tidak tersedia pada data demo; kandidat belum ditandai eligible.'],
                    ];
                    $remainingDocuments = [];
                }

                $studentSnapshot = $student->legacy_snapshot ?? [];
                $studentSnapshot['prototype_cohort'] = true;
                $studentSnapshot['prototype_period'] = $period->code;
                $studentSnapshot['status_krs'] = [
                    'status' => $krsStatus,
                    'note' => $krsRecord['note'] ?? null,
                    'advisor_name' => $krsRecord['advisor_name'] ?? null,
                    'source_sheet' => $krsRecord ? 'Status KRS Demo' : null,
                    'found_in_source' => (bool) $krsRecord,
                ];
                $student->update(['legacy_snapshot' => $studentSnapshot]);

                $batch = $batchesByProgram->get($program->id);
                $candidate = YudisiumCandidate::updateOrCreate([
                    'period_id' => $period->id,
                    'nim' => (string) $student->nim,
                ], [
                    'batch_id' => $batch?->id,
                    'program_id' => $program->id,
                    'student_id' => $student->id,
                    'application_id' => null,
                    'student_name' => $student->name,
                    'eligibility_status' => $eligibilityStatus,
                    'eligibility_snapshot' => [
                        'source' => 'prototype_synthetic_demo_dataset',
                        'is_simulation' => true,
                        'source_file' => 'Dataset Demo Sintetis Yudisium.json',
                        'source_sheet' => 'Data Mahasiswa Demo',
                        'source_row' => $row['source_row'] ?? null,
                        'historical_status' => $row['historical_status'] ?? null,
                        'summary' => $summary,
                        'items' => $items,
                        'remaining_documents' => $remainingDocuments,
                        'krs' => $studentSnapshot['status_krs'],
                        'limitations' => 'KOTA, MKU, mata kuliah wajib/pilihan dan dokumen pada lima profil Eligible adalah fixture simulasi untuk demo. Cocokkan dengan transkrip, SIAKAD, billing, serta arsip resmi sebelum penggunaan nyata.',
                    ],
                    'source_row' => $row['source_row'] ?? null,
                    'imported_at' => now(),
                ]);
                $candidateCount++;

                if (!$isDemoEligible) {
                    continue;
                }

                $application = YudisiumApplication::create([
                    'student_id' => $student->id,
                    'period_id' => $period->id,
                    'status' => 'draft',
                    'student_note' => 'SIMULASI PROTOTYPE: persyaratan akademik contoh sudah berstatus Eligible. Mahasiswa hanya perlu mengunggah POB Tugas Akhir dan sertifikat sebelum mengirim pengajuan.',
                ]);
                $candidate->update(['application_id' => $application->id]);

                foreach ($units as $unit) {
                    UnitApproval::create([
                        'application_id' => $application->id,
                        'unit_id' => $unit->id,
                        'status' => 'pending',
                    ]);
                }
                $rules = RequirementRule::where('is_active', true)->where(function ($q) use ($program) {
                    $q->whereNull('program_id')->orWhere('program_id', $program->id);
                })->get();
                foreach ($rules as $rule) {
                    RequirementFulfillment::updateOrCreate(
                        ['application_id' => $application->id, 'requirement_rule_id' => $rule->id],
                        ['eligibility_status' => $rule->requirement_type === 'academic' ? 'terpenuhi' : 'belum_terpenuhi', 'note' => $rule->requirement_type === 'academic' ? 'Fixture akademik simulasi; bukan transkrip resmi.' : 'Dokumen belum diunggah.', 'updated_at_status' => now()]
                    );
                }

                ApplicationLog::create([
                    'application_id' => $application->id,
                    'actor_id' => $timIct->id,
                    'action' => 'prototype_draft_prepared',
                    'from_status' => null,
                    'to_status' => 'draft',
                    'description' => 'Draft prototype disiapkan. Syarat akademik contoh dinyatakan Eligible; POB Tugas Akhir dan sertifikat belum diunggah. Semua nilai KOTA/MKU/wajib/pilihan bertanda SIMULASI.',
                ]);
                $draftCount++;
            }
        });

        $programCounts = collect($records)->groupBy('program_code')->map->count();
        $this->command?->info('Prototype MyUPJ berhasil disiapkan.');
        $this->command?->line('Mahasiswa per prodi: '.$programCounts->map(fn ($count, $code) => $code.'='.$count)->implode(', '));
        $this->command?->line('Total mahasiswa sampel: '.count($records).'; kandidat historis lengkap: '.$candidateCount.'.');
        $this->command?->line('Eligible simulasi: '.$eligibleCount.'; draft menunggu POB dan sertifikat: '.$draftCount.'; klarifikasi KRS: '.$krsHoldCount.'.');
        $this->command?->line('Periode aktif: '.$period->code.'. Login Tim ICT: tim_ict / password. Semua akun prototype: password.');
        $this->command?->warn('Hanya lima profil Eligible yang memiliki fixture akademik demo. Nilai KOTA/MKU/wajib/pilihan bukan catatan akademik resmi.');
    }
}
