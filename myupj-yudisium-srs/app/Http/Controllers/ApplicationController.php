<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\ApplicationLog;
use App\Models\ApplicationReview;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;
use App\Services\AcademicEligibilityService;
use App\Services\ApplicationRequirementService;
use App\Services\SrsActivityService;
use App\Services\HistoricalKrsVerificationService;
use App\Services\UnitReviewProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function index(AcademicEligibilityService $eligibility, HistoricalKrsVerificationService $historicalKrs)
    {
        $student = Auth::user()->student()->with(['program', 'academicData'])->firstOrFail();
        $period = YudisiumPeriod::where('is_active', true)->latest()->first();
        $applications = $student->applications()->with(['period','documents','reviews.reviewer','unitApprovals.unit','finalCheck'])->latest()->paginate(10);
        $currentApplication = $period
            ? $student->applications()->where('period_id', $period->id)->with(['period','documents','fulfillments.rule','reviews.reviewer','unitApprovals.unit','finalCheck'])->latest()->first()
            : null;
        $candidate = $period
            ? YudisiumCandidate::where('period_id', $period->id)->where('student_id', $student->id)->first()
            : null;
        $checks = $eligibility->evaluate($student, $currentApplication, false);
        $krsHold = $historicalKrs->hasHold($student, $candidate);
        $sourceEligible = in_array($candidate?->eligibility_status, ['eligible_source', 'eligible'], true);
        $eligible = !$krsHold && ($sourceEligible || ($checks['configured'] && $checks['passed']));
        $periodOpen = $period?->isOpenForRegistration() ?? false;
        $canRegister = $periodOpen && !$currentApplication && $eligible;
        $academicSnapshot = $period
            ? $student->academicData->firstWhere('period_id', $period->id)
            : null;
        $academicSnapshot ??= $student->academicData->sortByDesc('synced_at')->first();

        return view('applications.index', compact(
            'student', 'period', 'applications', 'currentApplication', 'candidate',
            'checks', 'eligible', 'periodOpen', 'canRegister', 'academicSnapshot', 'krsHold'
        ));
    }

    public function create(AcademicEligibilityService $eligibility, HistoricalKrsVerificationService $historicalKrs)
    {
        $student = Auth::user()->student()->with('program')->firstOrFail();
        $period = YudisiumPeriod::where('is_active', true)->latest()->first();
        if (!$period || !$period->isOpenForRegistration()) return redirect()->route('dashboard')->with('warning', 'Belum ada periode Yudisium yang sedang dibuka.');

        $candidate = YudisiumCandidate::where('period_id', $period->id)->where('student_id', $student->id)->first();
        if ($historicalKrs->hasHold($student, $candidate)) {
            return redirect()->route('applications.index')->with('warning', 'Pendaftaran ditahan sampai status KRS historis diklarifikasi dan diperiksa langsung oleh Biro Pendidikan.');
        }
        $sourceEligible = in_array($candidate?->eligibility_status, ['eligible_source','eligible'], true);
        $check = $eligibility->evaluate($student, null, false);
        if (!$sourceEligible && (!$check['configured'] || !$check['passed'])) {
            return redirect()->route('dashboard')->with('warning', 'Pendaftaran hanya dapat dimulai jika status kelayakan sudah Eligible. Periksa persyaratan atau hubungi Kaprodi/Sekprodi.');
        }
        $exists = $student->applications()->where('period_id', $period->id)->exists();
        $requirements = \App\Models\RequirementRule::where('is_active', true)
            ->where(function ($q) use ($student) { $q->whereNull('program_id')->orWhere('program_id', $student->program_id); })
            ->where(function ($q) use ($student) { $q->whereNull('specialization')->orWhere('specialization', $student->specialization); })
            ->orderBy('requirement_type')->orderBy('name')->get();
        return view('applications.create', compact('student','period','exists','requirements'));
    }

    public function store(Request $request, AcademicEligibilityService $eligibility, ApplicationRequirementService $requirements, SrsActivityService $activity, HistoricalKrsVerificationService $historicalKrs)
    {
        $student = Auth::user()->student()->with('program')->firstOrFail();
        $period = YudisiumPeriod::where('is_active', true)->latest()->firstOrFail();
        abort_unless($period->isOpenForRegistration(), 403, 'Periode Yudisium sedang tidak berada dalam tanggal pendaftaran.');
        $candidate = YudisiumCandidate::where('period_id', $period->id)->where('student_id', $student->id)->first();
        if ($historicalKrs->hasHold($student, $candidate)) {
            return redirect()->route('applications.index')->with('warning', 'Pendaftaran ditahan sampai status KRS historis diklarifikasi dan diperiksa langsung oleh Biro Pendidikan.');
        }
        $sourceEligible = in_array($candidate?->eligibility_status, ['eligible_source','eligible'], true);
        $academicCheck = $eligibility->evaluate($student, null, false);
        abort_unless($sourceEligible || ($academicCheck['configured'] && $academicCheck['passed']), 403, 'Mahasiswa belum berstatus Eligible.');
        $data = $request->validate(['student_note'=>['nullable','string','max:2000']]);
        if ($student->applications()->where('period_id',$period->id)->exists()) {
            return redirect()->route('applications.index')->with('warning','Pendaftaran untuk periode ini sudah tersedia.');
        }

        $application = DB::transaction(function () use ($student, $period, $data, $eligibility, $requirements, $activity, $historicalKrs) {
            $lockedPeriod = YudisiumPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedPeriod->isOpenForRegistration(), 403, 'Periode Yudisium sudah ditutup.');

            $lockedStudent = Student::query()
                ->whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedStudent->load(['program.academicRule', 'courseResults.course.kotaGroup', 'academicData']);

            $candidate = YudisiumCandidate::where('period_id', $lockedPeriod->id)
                ->where('student_id', $lockedStudent->id)
                ->lockForUpdate()
                ->first();
            abort_unless(!$historicalKrs->hasHold($lockedStudent, $candidate), 403, 'Status KRS masih perlu diverifikasi Biro Pendidikan.');

            $sourceEligible = in_array($candidate?->eligibility_status, ['eligible_source', 'eligible'], true);
            $academicCheck = $eligibility->evaluate($lockedStudent, null, false);
            abort_unless($sourceEligible || ($academicCheck['configured'] && $academicCheck['passed']), 403, 'Mahasiswa tidak lagi memenuhi status Eligible.');

            $existing = YudisiumApplication::query()
                ->where('student_id', $lockedStudent->id)
                ->where('period_id', $lockedPeriod->id)
                ->first();
            if ($existing) return null;

            $created = YudisiumApplication::create([
                'student_id' => $lockedStudent->id,
                'period_id' => $lockedPeriod->id,
                'status' => 'draft',
                'student_note' => $data['student_note'] ?? null,
            ]);

            $requirements->initialize($created, $sourceEligible || ($academicCheck['configured'] && $academicCheck['passed']));
            foreach (Unit::all() as $unit) {
                UnitApproval::firstOrCreate(
                    ['application_id' => $created->id, 'unit_id' => $unit->id],
                    ['status' => 'pending']
                );
            }
            $activity->log($created, Auth::id(), 'pendaftaran_dibuat', null, 'draft', 'Draft pendaftaran dibuat sesuai UC-02.');
            return $created;
        });

        if (!$application) {
            return redirect()->route('applications.index')->with('warning', 'Pendaftaran untuk periode ini sudah tersedia.');
        }

        return redirect()->route('applications.show', $application)->with('success', 'Draft pendaftaran tersimpan. Lengkapi persyaratan dan unggah dokumen sebelum mengirim untuk verifikasi.');
    }

    public function show(YudisiumApplication $application, AcademicEligibilityService $eligibility, ApplicationRequirementService $requirements)
    {
        if (Auth::user()->role === 'admin_unit') {
            $approval = $application->unitApprovals()->where('unit_id', Auth::user()->unit_id)->firstOrFail();
            return redirect()->route('units.show', $approval);
        }
        $this->ensureCanView($application);
        $requirements->syncRules($application);
        $application->load([
            'student.program.academicRule','student.courseResults.course.kotaGroup','student.academicData',
            'period','documents.reviewer','reviews.reviewer','unitApprovals.unit','logs.actor','fulfillments.rule',
            'verificationResults.verifier','verificationResults.unit','finalCheck.checker'
        ]);
        $checks = $eligibility->evaluate($application->student, $application, false);
        return view('applications.show', compact('application','checks'));
    }

    public function upload(Request $request, YudisiumApplication $application, ApplicationRequirementService $requirements, SrsActivityService $activity)
    {
        $this->ensureCanEdit($application);
        abort_unless(in_array($application->status, ['draft', 'needs_revision'], true), 403, 'Dokumen hanya dapat ditambah pada draft atau perbaikan.');
        $student = $application->student;
        $requirements->syncRules($application);
        $documentRules = \App\Models\RequirementRule::query()->where('is_active', true)
            ->where('requirement_type', 'document')
            ->whereNotNull('document_type')
            ->where(function ($q) use ($student) { $q->whereNull('program_id')->orWhere('program_id', $student->program_id); })
            ->where(function ($q) use ($student) { $q->whereNull('specialization')->orWhere('specialization', $student->specialization); })
            ->get();
        $allowedTypes = $documentRules->pluck('document_type')->unique()->values()->all();
        abort_if(empty($allowedTypes), 422, 'Aturan jenis dokumen belum tersedia. Hubungi Tim ICT.');

        $data = $request->validate([
            'document_type' => ['required', 'string', \Illuminate\Validation\Rule::in($allowedTypes)],
            'documents' => ['nullable', 'array', 'min:1', 'max:20'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg'],
        ]);
        $files = collect($data['documents'] ?? []);
        if (!empty($data['document'])) $files->push($data['document']);
        abort_if($files->isEmpty(), 422, 'Pilih minimal satu file untuk diunggah.');

        $rule = $documentRules->firstWhere('document_type', $data['document_type']);
        abort_if(!$rule, 422, 'Aturan dokumen tidak ditemukan.');
        $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
        $maxSizeKb = max(1, (int) floor(((float) $rule->max_size_mb) * 1024));
        foreach ($files as $file) {
            abort_unless($file->isValid(), 422, 'Salah satu file gagal dibaca.');
            abort_if($file->getSize() > $maxSizeKb * 1024, 422, 'Ukuran setiap file maksimal '.$rule->max_size_mb.' MB.');
        }

        $uploadedNames = [];
        $storedPaths = [];

        try {
            DB::transaction(function () use ($application, $rule, $requiredCount, $files, $requirements, $activity, &$uploadedNames, &$storedPaths) {
                $lockedApplication = YudisiumApplication::query()
                    ->whereKey($application->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $lockedApplication->loadMissing('student');
                abort_unless((int) $lockedApplication->student->user_id === (int) Auth::id(), 403, 'Pengajuan bukan milik akun Anda.');
                abort_unless(in_array($lockedApplication->status, ['draft', 'needs_revision'], true), 403, 'Dokumen hanya dapat ditambah pada draft atau perbaikan.');

                $activeDocs = $lockedApplication->documents()
                    ->where('document_type', $rule->document_type)
                    ->whereNotIn('review_status', ['replaced'])
                    ->orderBy('id')
                    ->get();
                $rejectedDocs = $activeDocs->where('review_status', 'rejected')->values();
                $availableSlots = max(0, $requiredCount - $activeDocs->count()) + $rejectedDocs->count();
                abort_if($files->count() > $availableSlots, 422,
                    'Persyaratan '.$rule->name.' membutuhkan '.$requiredCount.' berkas. Saat ini '.$activeDocs->count().' berkas aktif; Anda dapat mengunggah maksimal '.$availableSlots.' file lagi.');

                foreach ($files as $file) {
                    // A rejected document is replaced in its existing slot; valid/pending files stay intact.
                    $rejected = $lockedApplication->documents()
                        ->where('document_type', $rule->document_type)
                        ->where('review_status', 'rejected')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();
                    if ($rejected) {
                        $rejected->update([
                            'review_status' => 'replaced',
                            'review_note' => 'Digantikan oleh unggahan perbaikan mahasiswa.',
                        ]);
                    }

                    $path = $file->store('yudisium/'.$lockedApplication->id, 'local');
                    if (!$path) abort(500, 'File gagal disimpan ke penyimpanan privat.');
                    $storedPaths[] = $path;

                    $document = ApplicationDocument::create([
                        'application_id' => $lockedApplication->id,
                        'document_type' => $rule->document_type,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'review_status' => 'pending',
                    ]);
                    $requirements->markDocumentPending($document);
                    $uploadedNames[] = $document->original_name;
                    $activity->log(
                        $lockedApplication,
                        Auth::id(),
                        'dokumen_diunggah',
                        $lockedApplication->status,
                        $lockedApplication->status,
                        'Mahasiswa mengunggah '.$document->original_name.' untuk persyaratan '.$rule->name.'; menunggu verifikasi.'
                    );
                }
            });
        } catch (\Throwable $exception) {
            if ($storedPaths) Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return back()->with('success', count($uploadedNames).' dokumen berhasil diunggah untuk '.$rule->name.'. Setelah semua dokumen wajib lengkap, tekan Kirim Pengajuan agar masuk antrean Dosen PA.');
    }

    public function submit(YudisiumApplication $application, ApplicationRequirementService $requirements, SrsActivityService $activity)
    {
        $this->ensureCanEdit($application);
        abort_unless(in_array($application->status, ['draft', 'needs_revision'], true), 403, 'Pendaftaran tidak dapat dikirim pada status ini.');
        $student = $application->student()->with('advisor')->firstOrFail();
        $requirements->syncRules($application);

        $requiredDocumentRules = \App\Models\RequirementRule::query()->where('is_active', true)
            ->where('requirement_type', 'document')->where('is_required', true)->whereNotNull('document_type')
            ->where(function ($q) use ($student) { $q->whereNull('program_id')->orWhere('program_id', $student->program_id); })
            ->where(function ($q) use ($student) { $q->whereNull('specialization')->orWhere('specialization', $student->specialization); })
            ->get();
        $missing = [];
        foreach ($requiredDocumentRules as $rule) {
            $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
            $uploadedCount = $application->documents()->where('document_type', $rule->document_type)
                ->whereNotIn('review_status', ['replaced', 'rejected'])->count();
            if ($uploadedCount < $requiredCount) {
                $missing[] = $rule->name.' ('.$uploadedCount.'/'.$requiredCount.' berkas)';
            }
        }
        if ($missing) {
            return back()->with('error', 'Dokumen wajib belum lengkap: '.implode(', ', $missing).'.');
        }

        $submission = DB::transaction(function () use ($application, $student, $requiredDocumentRules, $activity) {
            $lockedApplication = YudisiumApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(in_array($lockedApplication->status, ['draft', 'needs_revision'], true), 409, 'Pengajuan sudah dikirim atau statusnya berubah. Muat ulang halaman.');

            $lockedStudent = $lockedApplication->student()->with('advisor')->firstOrFail();
            $currentRequiredDocumentRules = \App\Models\RequirementRule::query()
                ->where('is_active', true)
                ->where('requirement_type', 'document')
                ->where('is_required', true)
                ->whereNotNull('document_type')
                ->where(function ($q) use ($lockedStudent) { $q->whereNull('program_id')->orWhere('program_id', $lockedStudent->program_id); })
                ->where(function ($q) use ($lockedStudent) { $q->whereNull('specialization')->orWhere('specialization', $lockedStudent->specialization); })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $missingInsideTransaction = [];
            foreach ($currentRequiredDocumentRules as $rule) {
                $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
                $uploadedCount = $lockedApplication->documents()
                    ->where('document_type', $rule->document_type)
                    ->whereNotIn('review_status', ['replaced', 'rejected'])
                    ->count();
                if ($uploadedCount < $requiredCount) {
                    $missingInsideTransaction[] = $rule->name.' ('.$uploadedCount.'/'.$requiredCount.' berkas)';
                }
            }
            abort_if($missingInsideTransaction, 422, 'Dokumen wajib belum lengkap: '.implode(', ', $missingInsideTransaction).'.');

            $advisor = null;
            if ($lockedStudent->advisor_user_id) {
                $advisor = User::whereKey($lockedStudent->advisor_user_id)->where('is_active', true)
                    ->whereHas('roleAssignments', fn ($q) => $q->where('role', 'dosen_pa'))->first();
            }
            $firstStatus = $advisor ? 'dosen_pa_review' : 'kaprodi_review';
            $from = $lockedApplication->status;

            $lockedApplication->loadMissing('finalCheck');
            if ($lockedApplication->finalCheck) {
                ApplicationLog::create([
                    'application_id' => $lockedApplication->id,
                    'actor_id' => Auth::id(),
                    'action' => 'hasil_cek_akhir_dibuka_kembali',
                    'from_status' => $from,
                    'to_status' => $firstStatus,
                    'description' => 'Pengecekan akhir sebelumnya: '.($lockedApplication->finalCheck->final_status ?? '').' | '.($lockedApplication->finalCheck->note ?? ''),
                ]);
                $lockedApplication->finalCheck()->delete();
            }

            $lockedApplication->update(['status' => $firstStatus, 'submitted_at' => now(), 'return_note' => null]);
            $lockedApplication->reviews()->updateOrCreate(['stage' => 'dosen_pa'], [
                'status' => $advisor ? 'pending' : 'skipped',
                'reviewer_id' => null,
                'note' => $advisor ? null : 'Tidak ada Dosen PA aktif yang tertaut pada data mahasiswa.',
                'review_checks' => null,
                'review_reference' => null,
                'reviewed_at' => $advisor ? null : now(),
            ]);
            $lockedApplication->reviews()->updateOrCreate(['stage' => 'kaprodi'], [
                'status' => 'pending', 'reviewer_id' => null, 'note' => null,
                'review_checks' => null, 'review_reference' => null, 'reviewed_at' => null,
            ]);
            $lockedApplication->reviews()->where('stage', 'prodi')->delete();
            $lockedApplication->unitApprovals()->update([
                'status' => 'pending', 'note' => null, 'approved_by' => null,
                'review_checks' => null, 'review_reference' => null, 'review_data' => null, 'decided_at' => null,
            ]);

            $description = $advisor
                ? 'Pendaftaran dikirim ke Dosen PA untuk pemeriksaan awal, kemudian diteruskan kepada Kaprodi.'
                : 'Tidak ada Dosen PA aktif yang tertaut; pendaftaran langsung masuk antrean persetujuan Kaprodi.';
            $activity->log($lockedApplication, Auth::id(), 'pendaftaran_dikirim', $from, $firstStatus, $description);

            return ['advisor' => $advisor, 'first_status' => $firstStatus, 'student' => $lockedStudent];
        });

        $advisor = $submission['advisor'];
        $student = $submission['student'];
        if ($advisor) {
            $activity->notify($advisor, 'Ada pengajuan Yudisium mahasiswa bimbingan yang menunggu pemeriksaan Dosen PA.', $application->id);
        } else {
            $kaprodiIds = UserRole::where('role', 'kaprodi')->where('program_id', $student->program_id)->pluck('user_id');
            User::whereIn('id', $kaprodiIds)->where('is_active', true)->get()->each(
                fn ($kaprodi) => $activity->notify($kaprodi, 'Ada pendaftaran Yudisium yang menunggu persetujuan Kaprodi.', $application->id)
            );
        }

        return redirect()->route('applications.show', $application)->with('success', $advisor
            ? 'Pengajuan berhasil dikirim dan masuk antrean Dosen PA. Login sebagai Dosen PA untuk memeriksa.'
            : 'Pengajuan berhasil dikirim langsung ke antrean Kaprodi karena Dosen PA aktif belum ditetapkan.');
    }

    public function download(ApplicationDocument $document, UnitReviewProfileService $profiles)
    {
        $application = $document->application()->with('student')->firstOrFail();
        $this->ensureCanView($application);
        $user = Auth::user();
        if ($user->role === 'admin_unit') {
            $unit = $user->unit;
            abort_unless($unit,403,'Akun belum ditautkan ke Unit Terkait.');
            $profile = $profiles->forCode($unit->code);
            abort_unless(in_array($document->document_type,$profile['document_types'] ?? [],true),403,'Dokumen ini di luar kewenangan unit Anda.');
        }
        abort_unless(Storage::disk('local')->exists($document->file_path),404);
        return Storage::disk('local')->download($document->file_path,$document->original_name);
    }


    private function ensureCanView(YudisiumApplication $application): void
    {
        $user = Auth::user();
        $application->loadMissing('student');
        $allowed = match ($user->role) {
            'mahasiswa' => (int)$application->student->user_id === (int)$user->id,
            'kaprodi','sekprodi' => (int)$application->student->program_id === (int)$user->program_id,
            'dosen_pa' => (int)$application->student->advisor_user_id === (int)$user->id,
            'admin_unit' => $application->unitApprovals()->where('unit_id',$user->unit_id)->exists(),
            'fakultas' => true,
            default => false,
        };
        abort_unless($allowed,403,'Anda tidak memiliki kewenangan melihat pendaftaran ini.');
    }

    private function ensureCanEdit(YudisiumApplication $application): void
    {
        $user = Auth::user();
        $application->loadMissing('student');
        $allowed = $user->role === 'mahasiswa' && (int) $application->student->user_id === (int) $user->id;
        abort_unless($allowed, 403, 'Hanya mahasiswa pemilik pendaftaran yang dapat mengunggah dokumen atau mengirim pengajuan.');
    }
}
