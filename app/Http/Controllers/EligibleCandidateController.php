<?php

namespace App\Http\Controllers;

use App\Models\ApplicationLog;
use App\Models\Program;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumCandidateBatch;
use App\Models\YudisiumPeriod;
use App\Services\AcademicEligibilityService;
use App\Services\SrsActivityService;
use App\Services\HistoricalKrsVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EligibleCandidateController extends Controller
{
    public function index(Request $request, AcademicEligibilityService $eligibility, HistoricalKrsVerificationService $historicalKrs)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kaprodi', 'sekprodi'], true), 403);

        abort_unless($user->program_id, 403, 'Akun prodi belum terhubung ke program studi.');
        $programId = (int) $user->program_id;
        $programs = Program::whereKey($programId)->get();

        $periods = YudisiumPeriod::orderByDesc('is_active')->orderByDesc('opens_at')->orderByDesc('id')->get();
        $requestedPeriod = $request->integer('period_id');
        $periodId = $requestedPeriod && $periods->contains('id', $requestedPeriod)
            ? $requestedPeriod
            : (int) (YudisiumPeriod::where('is_active', true)->latest('id')->value('id') ?? $periods->first()->id ?? 0);

        $selectedProgram = $programs->firstWhere('id', $programId);
        $selectedPeriod = $periods->firstWhere('id', $periodId);
        $q = trim((string) $request->query('q', ''));
        $rows = collect();
        $importIssues = collect();
        $stats = ['total' => 0, 'eligible' => 0, 'not_eligible' => 0, 'already_applied' => 0, 'not_applied' => 0, 'draft' => 0, 'submitted' => 0];

        if ($selectedProgram && $selectedPeriod) {
            $studentsQuery = Student::query()
                ->where('program_id', $programId)
                ->with([
                    'program.academicRule',
                    'courseResults.course.kotaGroup',
                    'applications' => fn ($query) => $query->where('period_id', $periodId)->with('period'),
                ])
                ->orderBy('nim');

            if ($q !== '') {
                $studentsQuery->where(fn ($query) => $query->where('nim', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%"));
            }

            $students = $studentsQuery->get();
            $candidateMap = YudisiumCandidate::with('batch')
                ->where('period_id', $periodId)
                ->whereIn('nim', $students->pluck('nim'))
                ->get()->keyBy('nim');
            foreach ($students as $student) {
                // Status eligible untuk persiapan peserta hanya memeriksa syarat akademik.
                // POB dan sertifikat diperiksa setelah draft pengajuan dibuat.
                $check = $eligibility->evaluate($student, null, false);
                $application = $student->applications->first();
                $candidate = $candidateMap->get($student->nim);
                $krsHold = $historicalKrs->hasHold($student, $candidate);
                $sourceConfirmed = !$krsHold && $candidate?->eligibility_status === 'eligible_source'
                    && (int) $candidate->program_id === $programId
                    && (int) $candidate->student_id === (int) $student->id;
                $isEligible = !$krsHold && ($sourceConfirmed || ($check['configured'] && $check['passed']));
                if ($krsHold) {
                    $displayCheck = [
                        'passed' => false,
                        'configured' => true,
                        'summary' => 'Perlu verifikasi: status KRS historis belum diklarifikasi.',
                        'items' => [['label' => 'Status KRS historis', 'status' => 'failed', 'detail' => 'Jangan siapkan draft sampai petugas Biro Pendidikan memeriksa sumber resmi dan mencatat referensinya.']],
                    ];
                } elseif ($sourceConfirmed) {
                    $krs = data_get($candidate->eligibility_snapshot, 'krs.status', 'Tidak tercantum');
                    $displayCheck = [
                        'passed' => true,
                        'configured' => true,
                        'summary' => 'Sumber historis 2025-2: Lolos dan 10/10 checklist lama bertanda v. KRS: '.$krs.'.',
                        'items' => [['label' => 'Konfirmasi sumber historis', 'status' => 'passed', 'detail' => 'NIM dan prodi cocok. Berkas baru, transkrip resmi, billing, serta seluruh validasi periode simulasi tetap wajib diperiksa.']],
                    ];
                } else {
                    $displayCheck = $check;
                }
                $rows->push((object) [
                    'student' => $student,
                    'check' => $displayCheck,
                    'application' => $application,
                    'candidate' => $candidate,
                    'eligible' => $isEligible,
                    'source_confirmed' => $sourceConfirmed,
                ]);
            }

            $stats['total'] = $rows->count();
            $stats['eligible'] = $rows->where('eligible', true)->count();
            $stats['not_eligible'] = $stats['total'] - $stats['eligible'];
            $stats['already_applied'] = $rows->filter(fn ($row) => $row->application !== null)->count();
            $stats['not_applied'] = $rows->where('eligible', true)->whereNull('application')->count();
            $stats['draft'] = $rows->filter(fn ($row) => $row->application && in_array($row->application->status, ['draft', 'needs_revision'], true))->count();
            $stats['submitted'] = $rows->filter(fn ($row) => $row->application && !in_array($row->application->status, ['draft', 'needs_revision'], true))->count();
            $importIssues = YudisiumCandidate::with(['batch', 'student.program'])
                ->where('period_id', $periodId)->where('program_id', $programId)
                ->whereIn('eligibility_status', ['not_found', 'wrong_program'])
                ->latest()->take(100)->get();
        }

        $batches = YudisiumCandidateBatch::with(['program', 'period', 'creator'])
            ->where('program_id', $user->program_id)
            ->when($selectedPeriod, fn ($query) => $query->where('period_id', $selectedPeriod->id))
            ->latest()->take(8)->get();

        return view('candidates.index', compact(
            'programs', 'periods', 'selectedProgram', 'selectedPeriod', 'programId', 'periodId', 'rows', 'importIssues', 'stats', 'batches', 'q'
        ));
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['nim', 'nama'], ',', '"', '');
            fputcsv($output, ['2022051001', 'Contoh Nama Mahasiswa'], ',', '"', '');
            fclose($output);
        }, 'template_peserta_eligible.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, AcademicEligibilityService $eligibility, SrsActivityService $activity, HistoricalKrsVerificationService $historicalKrs)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kaprodi', 'sekprodi'], true), 403);

        $rules = [
            'period_id' => ['required', 'exists:yudisium_periods,id'],
            'candidate_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
        $data = $request->validate($rules);
        $programId = (int) $user->program_id;
        abort_unless($programId, 403, 'Akun prodi belum memiliki program studi.');

        $period = YudisiumPeriod::findOrFail($data['period_id']);
        $file = $data['candidate_file'];
        $path = $file->getRealPath();
        $firstLineContent = file_get_contents($path, false, null, 0, 4096) ?: '';
        $firstLine = strtok($firstLineContent, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $handle = fopen($path, 'r');
        if (!$handle) return back()->with('error', 'File CSV tidak dapat dibaca.');

        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        $header = array_map(fn ($value) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value))), $header ?: []);
        $header = array_map(fn ($value) => str_replace([' ', '-'], '_', $value), $header);
        if (!in_array('nim', $header, true)) {
            fclose($handle);
            return back()->with('error', 'Kolom wajib tidak ditemukan. Gunakan template dengan header nim,nama.');
        }
        $columns = array_flip($header);
        $summary = DB::transaction(function () use ($handle, $delimiter, $columns, $period, $programId, $file, $user, $eligibility, $historicalKrs, $activity) {
            $lockedPeriod = YudisiumPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            $batch = YudisiumCandidateBatch::create([
                'period_id' => $lockedPeriod->id,
                'program_id' => $programId,
                'created_by' => $user->id,
                'source' => 'csv',
                'verification_mode' => 'database',
                'original_filename' => $file->getClientOriginalName(),
            ]);

            $counts = ['total_rows' => 0, 'matched_rows' => 0, 'eligible_rows' => 0, 'not_eligible_rows' => 0, 'not_found_rows' => 0, 'wrong_program_rows' => 0, 'duplicate_rows' => 0];
            $seen = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $rowNumber++;
                $nim = trim((string) ($row[$columns['nim']] ?? ''));
                $importedName = isset($columns['nama']) ? trim((string) ($row[$columns['nama']] ?? '')) : '';
                if ($nim === '') continue;
                $counts['total_rows']++;

                if (isset($seen[$nim])) {
                    $counts['duplicate_rows']++;
                    continue;
                }
                $seen[$nim] = true;

                $student = Student::with(['program.academicRule', 'courseResults.course.kotaGroup'])->where('nim', $nim)->lockForUpdate()->first();
                $existingCandidate = YudisiumCandidate::where('period_id', $lockedPeriod->id)->where('nim', $nim)->lockForUpdate()->first();
                $krsVerification = data_get($existingCandidate?->eligibility_snapshot, 'krs_verification');
                $krsHold = $student ? $historicalKrs->hasHold($student, $existingCandidate) : false;
                $status = 'not_found';
                $snapshot = ['summary' => 'NIM tidak ditemukan pada data mahasiswa.', 'items' => []];
                if ($student) {
                    $counts['matched_rows']++;
                    if ((int) $student->program_id !== $programId) {
                        $status = 'wrong_program';
                        $snapshot = ['summary' => 'Mahasiswa terdaftar pada program studi yang berbeda.', 'items' => []];
                        $counts['wrong_program_rows']++;
                    } elseif ($krsHold) {
                        $status = 'needs_krs_verification';
                        $snapshot = [
                            'summary' => 'Status KRS pada sumber historis belum dinyatakan Sudah; perlu pemeriksaan Biro Pendidikan.',
                            'configured' => false,
                            'items' => [['label' => 'Status KRS historis', 'status' => 'failed', 'detail' => 'Petugas Biro Pendidikan harus mencocokkan status KRS pada sumber resmi dan menyimpan referensi pemeriksaannya.']],
                        ];
                        $counts['not_eligible_rows']++;
                    } else {
                        $check = $eligibility->evaluate($student, null, false);
                        $status = !$check['configured'] ? 'needs_configuration' : ($check['passed'] ? 'eligible' : 'not_eligible');
                        $snapshot = ['summary' => $check['summary'], 'configured' => $check['configured'], 'items' => $check['items']];
                        if ($status === 'eligible') $counts['eligible_rows']++;
                        else $counts['not_eligible_rows']++;
                    }
                } else {
                    $counts['not_found_rows']++;
                }
                if (is_array($krsVerification)) {
                    $snapshot['krs_verification'] = $krsVerification;
                }

                $candidate = $existingCandidate ?: new YudisiumCandidate([
                    'period_id' => $lockedPeriod->id,
                    'nim' => $nim,
                ]);
                $candidate->fill([
                    'batch_id' => $batch->id,
                    'program_id' => $programId,
                    'student_id' => $student?->id,
                    'student_name' => $importedName !== '' ? $importedName : $student?->name,
                    'eligibility_status' => $status,
                    'eligibility_snapshot' => $snapshot,
                    'source_row' => $rowNumber,
                    'imported_at' => now(),
                ])->save();
            }

            fclose($handle);
            $batch->update($counts);
            $activity->audit('Impor daftar peserta Yudisium: '.$file->getClientOriginalName().' ('.$counts['total_rows'].' baris)', $user->id, 'YudisiumCandidateBatch', $batch->id);
            return ['batch' => $batch, 'counts' => $counts];
        });

        $c = $summary['counts'];
        $message = "Impor selesai dengan pemeriksaan akademik database: {$c['eligible_rows']} eligible, {$c['not_eligible_rows']} belum memenuhi/aturan belum siap, {$c['wrong_program_rows']} beda prodi, {$c['not_found_rows']} NIM tidak ditemukan, {$c['duplicate_rows']} baris duplikat.";
        return redirect()->route('candidates.index', ['program_id' => $programId, 'period_id' => $period->id])->with('success', $message);
    }

    public function prepareDrafts(Request $request, AcademicEligibilityService $eligibility, SrsActivityService $activity, \App\Services\ApplicationRequirementService $requirements, HistoricalKrsVerificationService $historicalKrs)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kaprodi', 'sekprodi'], true), 403);
        $rules = [
            'period_id' => ['required', 'exists:yudisium_periods,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:students,id'],
        ];
        $data = $request->validate($rules);
        $programId = (int) $user->program_id;
        abort_unless($programId, 403, 'Akun prodi belum memiliki program studi.');
        $period = YudisiumPeriod::findOrFail($data['period_id']);
        abort_unless($period->isOpenForRegistration(), 422, 'Periode ini belum/tidak dibuka pada tanggal sekarang.');

        $result = DB::transaction(function () use ($data, $programId, $period, $eligibility, $user, $requirements, $historicalKrs, $activity) {
            $lockedPeriod = YudisiumPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedPeriod->isOpenForRegistration(), 422, 'Periode sudah ditutup atau tidak aktif.');

            $created = 0; $existing = 0; $skipped = 0;
            $students = Student::with(['program.academicRule', 'courseResults.course.kotaGroup'])
                ->where('program_id', $programId)->whereIn('id', $data['student_ids'])
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($students as $student) {
                $existingCandidate = YudisiumCandidate::where('period_id', $lockedPeriod->id)->where('nim', $student->nim)->lockForUpdate()->first();
                $krsVerification = data_get($existingCandidate?->eligibility_snapshot, 'krs_verification');
                $krsHold = $historicalKrs->hasHold($student, $existingCandidate);
                $sourceConfirmed = !$krsHold
                    && $existingCandidate?->eligibility_status === 'eligible_source'
                    && (int) $existingCandidate->program_id === $programId
                    && (int) $existingCandidate->student_id === (int) $student->id;
                $check = $sourceConfirmed ? [
                    'configured' => true,
                    'passed' => true,
                    'summary' => 'Dikonfirmasi dari daftar eligible sumber resmi.',
                    'items' => [['label' => 'Daftar eligible sumber resmi', 'status' => 'passed', 'detail' => 'NIM dan program studi cocok. Validasi pengajuan tetap wajib.']],
                ] : $eligibility->evaluate($student, null, false);
                if ($krsHold || !$check['configured'] || !$check['passed']) {
                    $skipped++;
                    continue;
                }

                $application = YudisiumApplication::firstOrCreate(
                    ['student_id' => $student->id, 'period_id' => $lockedPeriod->id],
                    ['status' => 'draft']
                );

                if ($application->wasRecentlyCreated) {
                    $created++;
                    $requirements->initialize($application, $sourceConfirmed || ($check['configured'] && $check['passed']));
                    foreach (Unit::all() as $unit) {
                        UnitApproval::firstOrCreate(
                            ['application_id' => $application->id, 'unit_id' => $unit->id],
                            ['status' => 'pending']
                        );
                    }
                    ApplicationLog::create([
                        'application_id' => $application->id,
                        'actor_id' => $user->id,
                        'action' => 'draft_prepared_from_eligible_list',
                        'to_status' => 'draft',
                        'description' => $sourceConfirmed
                            ? 'Draft disiapkan dari daftar eligible sumber resmi. Mahasiswa tetap harus melengkapi dokumen dan mengirim pengajuan; validasi akademik/dokumen tetap berjalan.'
                            : 'Draft disiapkan massal dari hasil pemeriksaan akademik database. Mahasiswa tetap harus melengkapi dokumen dan mengirim pengajuan sendiri.',
                    ]);
                } else {
                    $existing++;
                }

                $candidate = YudisiumCandidate::firstOrNew(['period_id' => $lockedPeriod->id, 'nim' => $student->nim]);
                $candidate->fill([
                    'program_id' => $programId,
                    'student_id' => $student->id,
                    'application_id' => $application->id,
                    'student_name' => $student->name,
                    'eligibility_status' => $sourceConfirmed ? 'eligible_source' : 'eligible',
                    'eligibility_snapshot' => array_filter([
                        'summary' => $check['summary'], 'configured' => true, 'items' => $check['items'],
                        'krs_verification' => $krsVerification ?? null,
                    ], fn ($value) => $value !== null),
                ]);
                $candidate->save();
            }

            $activity->audit('Persiapan pendaftaran bulk periode '.$lockedPeriod->name.': '.$created.' draft baru, '.$existing.' sudah ada, '.$skipped.' dilewati', $user->id, 'YudisiumPeriod', $lockedPeriod->id);
            return compact('created', 'existing', 'skipped');
        });

        $message = "Draft baru: {$result['created']}. Sudah memiliki pengajuan: {$result['existing']}. Dilewati karena belum eligible: {$result['skipped']}. Mahasiswa tetap harus login, melengkapi berkas, dan menekan Kirim Pengajuan.";
        return redirect()->route('candidates.index', ['program_id' => $programId, 'period_id' => $period->id])->with('success', $message);
    }

}
