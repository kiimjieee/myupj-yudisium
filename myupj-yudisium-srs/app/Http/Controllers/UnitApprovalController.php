<?php

namespace App\Http\Controllers;

use App\Models\AcademicRule;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;
use App\Models\VerificationResult;
use App\Services\AcademicRuleVerificationService;
use App\Services\ApplicationRequirementService;
use App\Services\AcademicEligibilityService;
use App\Services\SrsActivityService;
use App\Services\UnitReviewProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UnitApprovalController extends Controller
{
    public function index(Request $request, UnitReviewProfileService $profiles)
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin_unit', 403);

        abort_unless($user->unit_id, 403, 'Akun petugas belum ditautkan ke unit.');
        $unitId = (int) $user->unit_id;

        $baseScope = UnitApproval::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $pendingScope = (clone $baseScope)->whereHas('application', fn ($q) => $q->where('status', 'unit_review'));

        $pendingCount = (clone $pendingScope)->where('status', 'pending')->count();
        $approvedCount = (clone $baseScope)->where('status', 'valid')->count();
        $returnedCount = (clone $baseScope)->where('status', 'belum_valid')->count();

        $approvals = (clone $pendingScope)
            ->with(['application.student.program', 'application.student.advisor', 'application.period', 'unit'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(18)
            ->withQueryString();

        $recentApprovals = UnitApproval::query()
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->where('unit_id', $user->unit_id)
            ->whereIn('status', ['valid', 'belum_valid'])
            ->with(['application.student.program.academicRule', 'unit', 'approver'])
            ->latest('decided_at')
            ->limit(8)
            ->get();

        $units = collect([$user->unit])->filter();
        $selectedUnit = $user->unit;
        $selectedProfile = $selectedUnit ? $profiles->forCode($selectedUnit->code) : null;
        $activePeriod = YudisiumPeriod::where('is_active', true)->latest('id')->first();
        $isBiroEducation = $selectedUnit?->code === 'BIRO_PENDIDIKAN';
        $krsCandidates = $isBiroEducation && $activePeriod
            ? YudisiumCandidate::with(['student.program'])
                ->where('period_id', $activePeriod->id)
                ->where('eligibility_status', 'needs_krs_verification')
                ->latest('updated_at')
                ->get()
            : collect();

        return view('units.index', compact(
            'approvals', 'recentApprovals', 'units', 'selectedUnit', 'selectedProfile',
            'pendingCount', 'approvedCount', 'returnedCount', 'unitId',
            'activePeriod', 'isBiroEducation', 'krsCandidates'
        ));
    }

    /** Preliminary manual check for historical KRS blockers, before a student can become eligible to submit. */
    public function krsDecision(Request $request, YudisiumCandidate $candidate, AcademicEligibilityService $eligibility, SrsActivityService $activity)
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin_unit' && $user->unit?->code === 'BIRO_PENDIDIKAN', 403,
            'Klarifikasi KRS historis hanya dapat dilakukan oleh petugas Biro Pendidikan.');

        $data = $request->validate([
            'result' => ['required', 'in:clear,issue'],
            'reference' => ['required', 'string', 'max:255'],
            'note' => ['required', 'string', 'max:1500'],
        ]);

        $result = DB::transaction(function () use ($candidate, $user, $data, $eligibility, $activity) {
            // Follow the same lock order as candidate import and draft preparation: period -> candidate.
            $period = YudisiumPeriod::query()->whereKey($candidate->period_id)->lockForUpdate()->firstOrFail();
            $lockedCandidate = YudisiumCandidate::query()
                ->with(['student.program.academicRule', 'student.courseResults.course.kotaGroup', 'student.academicData'])
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($period->id === $lockedCandidate->period_id, 409, 'Periode kandidat berubah. Muat ulang halaman.');
            abort_unless($period->is_active, 409, 'Klarifikasi hanya dapat dilakukan untuk periode yang sedang aktif.');
            abort_unless($lockedCandidate->student, 422, 'Data mahasiswa untuk kandidat ini tidak ditemukan. Periksa ulang impor peserta.');
            abort_unless($lockedCandidate->eligibility_status === 'needs_krs_verification', 409,
                'Kandidat ini tidak lagi menunggu klarifikasi KRS. Muat ulang halaman.');

            $verifiedAt = now();
            $snapshot = $lockedCandidate->eligibility_snapshot ?? [];
            $snapshot['krs_verification'] = [
                'status' => $data['result'],
                'reference' => trim($data['reference']),
                'note' => trim($data['note']),
                'verified_by' => $user->id,
                'verified_by_name' => $user->name,
                'verified_at' => $verifiedAt->toIso8601String(),
                'period_id' => $period->id,
            ];

            if ($data['result'] === 'clear') {
                $academic = $eligibility->evaluate($lockedCandidate->student, null, false);
                $newStatus = !$academic['configured'] ? 'needs_configuration' : ($academic['passed'] ? 'eligible' : 'not_eligible');
                $snapshot['summary'] = 'Status KRS historis telah diklarifikasi Biro Pendidikan. '.$academic['summary'];
                $snapshot['configured'] = $academic['configured'];
                $snapshot['items'] = $academic['items'];
            } else {
                $newStatus = 'needs_krs_verification';
                $snapshot['summary'] = 'Status KRS belum dinyatakan clear oleh Biro Pendidikan. Kandidat tetap ditahan.';
                $snapshot['items'] = [[
                    'label' => 'Status KRS historis',
                    'status' => 'failed',
                    'detail' => trim($data['note']),
                ]];
            }

            $lockedCandidate->update([
                'eligibility_status' => $newStatus,
                'eligibility_snapshot' => $snapshot,
            ]);

            $activity->audit(
                'Klarifikasi KRS historis '.$lockedCandidate->nim.': '.strtoupper($data['result']).' · '.$data['reference'],
                $user->id,
                'YudisiumCandidate',
                $lockedCandidate->id
            );

            return [
                'status' => $newStatus,
                'student' => $lockedCandidate->student->loadMissing('user'),
                'nim' => $lockedCandidate->nim,
            ];
        });

        if ($result['student']->user) {
            $activity->notify(
                $result['student']->user,
                $data['result'] === 'clear'
                    ? 'Biro Pendidikan telah mengklarifikasi status KRS historis Anda. Periksa status kelayakan terbaru pada menu Peserta Eligible.'
                    : 'Status KRS masih memerlukan klarifikasi. Silakan hubungi Biro Pendidikan untuk informasi lebih lanjut.'
            );
        }

        $message = $data['result'] === 'clear'
            ? 'Klarifikasi KRS berhasil disimpan. Kelayakan akademik dihitung ulang; status akhir bisa tetap belum eligible jika syarat lain belum terpenuhi.'
            : 'Status KRS tetap ditahan. Catatan dan referensi pemeriksaan telah disimpan.';
        return redirect()->route('units.index')->with('success', $message);
    }

    public function show(UnitApproval $approval, UnitReviewProfileService $profiles)
    {
        $user = Auth::user();
        $this->authorizeUnitApproval($user, $approval);

        $approval->load([
            'application.student.program.academicRule',
            'application.student.advisor',
            'application.period',
            'application.documents',
            'application.reviews.reviewer',
            'unit',
            'approver',
        ]);

        $unit = $approval->unit;
        $student = $approval->application->student;
        $profile = $profiles->forCode($unit->code);
        if ($unit->code === 'BIRO_PENDIDIKAN') {
            $student->load(['courseResults.course.kotaGroup', 'program.academicRule']);
        }

        // A unit sees only documents assigned to its job description.
        if ($user->role === 'admin_unit') {
            $allowedDocuments = $profile['document_types'] ?? [];
            $approval->application->setRelation(
                'documents',
                $approval->application->documents->whereIn('document_type', $allowedDocuments)->values()
            );
            $approval->application->setRelation('unitApprovals', collect([$approval]));
        }

        $legacyChecks = data_get($student->legacy_snapshot, 'legacy_checks', []);
        $legacyKey = $profile['legacy_key'] ?? null;
        $legacyValue = $legacyKey ? ($legacyChecks[$legacyKey] ?? null) : null;
        $academicSummary = [
            'total_sks' => $student->total_sks,
            'gpa' => $student->gpa,
            'study_semesters' => $student->study_semesters,
            'grade_below_b_minus' => $student->grade_below_b_minus,
            'predicate' => $student->graduation_predicate,
            'intake' => $student->intake_myupj,
            'jsdp_points' => $student->jsdp_points,
        ];

        return view('units.show', compact(
            'approval', 'unit', 'student', 'profile', 'legacyChecks', 'legacyValue', 'academicSummary'
        ));
    }

    public function decide(Request $request, UnitApproval $approval, UnitReviewProfileService $profiles, ApplicationRequirementService $requirements, SrsActivityService $activity, AcademicRuleVerificationService $academicRules)
    {
        $user = Auth::user();
        $this->authorizeUnitApproval($user, $approval);

        $approval->load(['application.student.program.academicRule', 'unit']);
        $application = $approval->application;
        $student = $application->student;
        $unit = $approval->unit;
        abort_unless($application->status === 'unit_review', 403, 'Pengajuan belum memasuki tahap validasi unit.');
        abort_unless($approval->status === 'pending', 409, 'Tugas unit ini sudah diputuskan.');

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:2000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'checks' => ['nullable', 'array'],
            'review_data' => ['nullable', 'array'],
        ]);

        $profile = $profiles->forCode($unit->code);

        // Unit-specific data is mandatory for approval. A unit must still be able to
        // return an application when a source system is unavailable or evidence is incomplete.
        $isApproval = $data['decision'] === 'approve';
        $requiredOrNullable = $isApproval ? 'required' : 'nullable';

        if ($unit->code === 'KEUANGAN') {
            $specific = $request->validate([
                'review_data.billing_status' => [$requiredOrNullable, 'nullable', 'in:clear,outstanding'],
                'review_data.tuition_outstanding' => [$requiredOrNullable, 'nullable', 'numeric', 'min:0'],
                'review_data.yudisium_outstanding' => [$requiredOrNullable, 'nullable', 'numeric', 'min:0'],
                'review_data.fines_outstanding' => [$requiredOrNullable, 'nullable', 'numeric', 'min:0'],
                'review_data.other_outstanding' => [$requiredOrNullable, 'nullable', 'numeric', 'min:0'],
                'review_data.billing_checked_at' => [$requiredOrNullable, 'nullable', 'date'],
            ]);
            $reviewData = $specific['review_data'] ?? [];
            $financeKeys = ['tuition_outstanding', 'yudisium_outstanding', 'fines_outstanding', 'other_outstanding'];
            $allFinanceValuesPresent = collect($financeKeys)->every(fn ($key) => array_key_exists($key, $reviewData) && $reviewData[$key] !== null && $reviewData[$key] !== '');
            $reviewData['outstanding_amount'] = $allFinanceValuesPresent
                ? array_sum(array_map(fn ($key) => (float) $reviewData[$key], $financeKeys))
                : null;
        } elseif ($unit->code === 'BIRO_PENDIDIKAN') {
            $academicRule = $student->program?->academicRule;
            if ($isApproval && (!$academicRule || !$academicRule->is_configured)) {
                return back()->withInput()->withErrors([
                    'review_data' => 'Aturan akademik program studi belum dikonfigurasi. Tim ICT harus menyimpan aturan program sebelum Biro Pendidikan dapat menyetujui.',
                ]);
            }

            $ruleForValidation = $academicRule ?: new AcademicRule();
            $specific = $request->validate($academicRules->validationRules($ruleForValidation, $isApproval));
            $reviewData = $specific['review_data'] ?? [];

            if ($academicRules->hasKotaRequirement($ruleForValidation)) {
                $groupCount = min(5, max(0, (int) ($ruleForValidation->kota_group_count ?? 0)));
                $groupNumbers = $groupCount > 0 ? range(1, $groupCount) : [];
                $reviewData['kota_group_count'] = collect($groupNumbers)
                    ->filter(fn ($number) => ($reviewData['kota_rumpun_'.$number] ?? 'no') === 'yes')
                    ->count();
            } else {
                $reviewData['kota_group_count'] = 0;
                $reviewData['kota_status'] = 'not_applicable';
            }
        } else {
            $specific = $request->validate([
                'review_data.unit_result' => [$requiredOrNullable, 'nullable', 'in:clear,needs_revision'],
                'review_data.checked_at' => [$requiredOrNullable, 'nullable', 'date'],
                'review_data.result_note' => ['nullable', 'string', 'max:1000'],
            ]);
            $reviewData = $specific['review_data'] ?? [];
        }

        if ($data['decision'] === 'approve') {
            $submittedChecks = $data['checks'] ?? [];
            $missing = collect($profile['checks'])->filter(function ($item) use ($submittedChecks) {
                return (string) ($submittedChecks[$item['key']] ?? '0') !== '1';
            })->pluck('label')->values()->all();

            if ($missing) {
                return back()->withInput()->withErrors([
                    'checks' => 'Belum semua pemeriksaan dilakukan: '.implode('; ', $missing),
                ]);
            }

            if (($profile['requires_reference'] ?? false) && trim((string) ($data['reference'] ?? '')) === '') {
                return back()->withInput()->withErrors([
                    'reference' => 'Referensi bukti wajib diisi oleh unit ini sebelum menyetujui.',
                ]);
            }

            if ($unit->code === 'KEUANGAN'
                && ($reviewData['billing_status'] !== 'clear' || (float) $reviewData['outstanding_amount'] > 0)) {
                return back()->withInput()->withErrors([
                    'review_data.billing_status' => 'Belum dapat disetujui: status keuangan harus CLEAR dan nominal tunggakan harus Rp0. Pilih Minta Perbaikan bila masih ada tagihan.',
                ]);
            }

            if (!in_array($unit->code, ['KEUANGAN', 'BIRO_PENDIDIKAN'], true)
                && ($reviewData['unit_result'] ?? null) !== 'clear') {
                return back()->withInput()->withErrors([
                    'review_data.unit_result' => 'Unit hanya dapat menyetujui jika hasil akhir pemeriksaan berstatus CLEAR. Pilih Minta Perbaikan bila masih ada kekurangan.',
                ]);
            }

            if ($unit->code === 'BIRO_PENDIDIKAN') {
                $academicRule = $student->program?->academicRule;
                if (!$academicRule || !$academicRule->is_configured) {
                    return back()->withInput()->withErrors([
                        'review_data' => 'Aturan akademik program studi belum dikonfigurasi. Persetujuan Biro Pendidikan ditahan sampai aturan tersedia.',
                    ]);
                }

                $academicProblems = $academicRules->issues($academicRule, $reviewData);
                if ($academicProblems) {
                    return back()->withInput()->withErrors([
                        'review_data' => 'Biro Pendidikan belum dapat menyetujui: '.implode(' ', $academicProblems),
                    ]);
                }
            }
        } elseif (trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors(['note' => 'Catatan wajib diberikan saat meminta perbaikan.']);
        }

        if ($unit->code === 'BIRO_PENDIDIKAN'
            && strtolower((string) data_get($student->legacy_snapshot, 'status_krs.status')) === 'belum'
            && $data['decision'] === 'approve'
            && trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors([
                'note' => 'Status KRS historis tercatat Belum. Catat klarifikasi/perubahan status berdasarkan SIAKAD pada kolom catatan sebelum menyetujui.',
            ]);
        }

        $decision = $data['decision'];

        DB::transaction(function () use ($approval, $application, $user, $data, $decision, $profile, $student, $unit, $reviewData, $requirements, $activity, $academicRules) {
            $lockedApplication = \App\Models\YudisiumApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedApplication->status === 'unit_review', 409, 'Status pengajuan telah berubah. Muat ulang antrean.');

            $lockedApproval = UnitApproval::query()
                ->whereKey($approval->id)
                ->where('application_id', $lockedApplication->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless((int) $lockedApproval->unit_id === (int) $unit->id, 403, 'Tugas unit tidak cocok dengan kewenangan petugas.');
            abort_unless($lockedApproval->status === 'pending', 409, 'Tugas unit sudah diproses oleh petugas lain.');

            if ($decision === 'approve' && $unit->code === 'BIRO_PENDIDIKAN') {
                $currentRule = AcademicRule::query()
                    ->where('program_id', $student->program_id)
                    ->lockForUpdate()
                    ->first();
                abort_unless($currentRule && $currentRule->is_configured, 409,
                    'Aturan akademik program berubah atau belum dikonfigurasi. Muat ulang dan periksa kembali.');
                $currentProblems = $academicRules->issues($currentRule, $reviewData);
                abort_if($currentProblems, 409,
                    'Aturan akademik berubah saat pemeriksaan berlangsung. Periksa kembali data resmi: '.implode(' ', $currentProblems));
            }

            $from = $lockedApplication->status;

            $checkSnapshot = [];
            if ($decision === 'approve') {
                foreach ($profile['checks'] as $item) {
                    $checkSnapshot[$item['key']] = [
                        'label' => $item['label'],
                        'checked' => true,
                        'checked_by' => $user->id,
                        'checked_at' => now()->toIso8601String(),
                    ];
                }
            }

            $lockedApproval->update([
                'status' => $decision === 'approve' ? 'valid' : 'belum_valid',
                'approved_by' => $user->id,
                'note' => $data['note'] ?? null,
                'review_checks' => $checkSnapshot ?: null,
                'review_reference' => $data['reference'] ?? null,
                'review_data' => $reviewData ?: null,
                'decided_at' => now(),
            ]);

            $assignedDocumentTypes = $profile['document_types'] ?? [];
            if ($assignedDocumentTypes) {
                $lockedApplication->documents()
                    ->whereIn('document_type', $assignedDocumentTypes)
                    ->whereNotIn('review_status', ['replaced'])
                    ->update([
                        'review_status' => $decision === 'approve' ? 'approved' : 'rejected',
                        'reviewed_by' => $user->id,
                        'review_note' => $data['note'] ?? ($decision === 'approve' ? 'Diverifikasi oleh unit '.$unit->name.'.' : 'Perlu perbaikan oleh unit '.$unit->name.'.'),
                        'reviewed_at' => now(),
                    ]);
            }

            VerificationResult::create([
                'application_id' => $lockedApplication->id,
                'verifier_id' => $user->id,
                'unit_id' => $unit->id,
                'verifier_type' => 'unit',
                'result' => $decision === 'approve' ? 'valid' : 'belum_valid',
                'note' => trim(($data['note'] ?? '').(($data['reference'] ?? '') ? ' | Referensi: '.$data['reference'] : '')) ?: null,
                'verified_at' => now(),
            ]);

            if ($assignedDocumentTypes) {
                $lockedApplication->documents()->whereIn('document_type', $assignedDocumentTypes)->whereNotIn('review_status', ['replaced'])->get()->each(function ($doc) use ($requirements, $user, $data, $decision) {
                    $requirements->updateDocumentStatus($doc, $decision === 'approve', $data['note'] ?? null, $user->id);
                });
            }

            if ($decision === 'reject') {
                $lockedApplication->update([
                    'status' => 'needs_revision',
                    'return_note' => 'Validasi '.$unit->name.' memerlukan perbaikan: '.($data['note'] ?? 'Perlu dilengkapi.'),
                ]);
                $to = 'needs_revision';
            } else {
                $allUnitsValid = $lockedApplication->unitApprovals()->where('status', '!=', 'valid')->doesntExist();
                $dosenPaReview = $lockedApplication->reviews()->where('stage', 'dosen_pa')->first();
                $dosenPaValid = !$dosenPaReview || in_array($dosenPaReview->status, ['approved', 'skipped'], true);
                $kaprodiValid = $lockedApplication->reviews()->where('stage', 'kaprodi')->where('status', 'approved')->exists();
                $allRequirementsValid = $requirements->allRequiredFulfilled($lockedApplication);
                $registered = $allUnitsValid && $dosenPaValid && $kaprodiValid && $allRequirementsValid;
                if ($registered) {
                    $lockedApplication->update(['status' => 'terdaftar']);
                }
                $to = $registered ? 'terdaftar' : 'unit_review';
            }

            $activity->log(
                $lockedApplication,
                $user->id,
                'unit_'.$decision.'_'.$unit->code,
                $from,
                $to,
                $unit->name.': '.($data['note'] ?? '').(($data['reference'] ?? '') ? ' | Referensi: '.$data['reference'] : '')
            );
        });

        if ($decision === 'approve') {
            $fresh = $application->fresh();
            if ($fresh?->status === 'terdaftar') {
                $activity->notify($fresh->student->user, 'Seluruh persyaratan dan validasi unit telah Valid. Pendaftaran Anda berstatus Terdaftar.', $fresh->id);
            }
        } else {
            $activity->notify($student->user, 'Validasi '.$unit->name.' belum valid. Catatan: '.($data['note'] ?? ''), $application->id);
        }
        return redirect()->route('units.index')->with('success', $decision === 'approve' ? 'Hasil unit berhasil disimpan sebagai Valid.' : 'Hasil unit disimpan sebagai Belum Valid dan pendaftaran dikembalikan untuk perbaikan.');
    }

    private function authorizeUnitApproval($user, UnitApproval $approval): void
    {
        abort_unless(
            $user->role === 'admin_unit' && (int) $approval->unit_id === (int) $user->unit_id,
            403,
            'Akun ini hanya dapat memeriksa tugas dari unit yang ditugaskan.'
        );
    }
}
