<?php

namespace App\Http\Controllers;

use App\Models\AcademicRule;
use App\Models\ApplicationReview;
use App\Models\ApplicationDocument;
use App\Models\VerificationResult;
use App\Models\YudisiumApplication;
use App\Models\User;
use App\Models\UserRole;
use App\Models\RequirementRule;
use App\Services\UnitReviewProfileService;
use App\Services\AcademicEligibilityService;
use App\Services\ApplicationRequirementService;
use App\Services\SrsActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        abort_unless(in_array($user->role, ['dosen_pa', 'kaprodi'], true), 403);

        $query = YudisiumApplication::with(['student.program', 'period']);
        if ($user->role === 'dosen_pa') {
            $query->where('status', 'dosen_pa_review')
                ->whereHas('student', fn ($q) => $q->where('advisor_user_id', $user->id));
            $title = 'Verifikasi Dosen PA';
            $eyebrow = 'PEMERIKSAAN DOSEN PEMBIMBING AKADEMIK';
            $description = 'Periksa kesiapan mahasiswa bimbingan sebelum pengajuan diteruskan kepada Kaprodi.';
        } elseif ($user->role === 'kaprodi') {
            $query->where('status', 'kaprodi_review')
                ->whereHas('student', fn ($q) => $q->where('program_id', $user->program_id));
            $title = 'Persetujuan Kaprodi';
            $eyebrow = 'PERSETUJUAN KETUA PROGRAM STUDI';
            $description = 'Periksa data akademik dan dokumen mahasiswa. Setelah disetujui, pengajuan langsung diteruskan ke validasi Unit/Biro Pendidikan.';
        }

        $applications = $query->latest('submitted_at')->paginate(15);
        return view('reviews.index', compact('title', 'eyebrow', 'description', 'applications'));
    }

    public function decision(
        Request $request,
        YudisiumApplication $application,
        AcademicEligibilityService $eligibility,
        SrsActivityService $activity,
        UnitReviewProfileService $unitProfiles
    ) {
        $user = Auth::user();
        $application->load(['student.program', 'student.advisor', 'documents', 'fulfillments.rule']);
        abort_unless($this->canReview($user, $application), 403);

        $stage = $this->stageFor($user, $application);
        $expectedStatus = $stage === 'dosen_pa' ? 'dosen_pa_review' : 'kaprodi_review';
        abort_unless($application->status === $expectedStatus, 409, 'Pengajuan tidak berada pada antrean verifikasi akun Anda.');

        $data = $request->validate([
            'decision' => ['required', 'in:approve,return'],
            'note' => ['nullable', 'string', 'max:2000'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['decision'] === 'return' && trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors(['note' => 'Catatan wajib diisi jika pengajuan dikembalikan.']);
        }

        // Pemeriksaan akademik dan kelengkapan dokumen menjadi keputusan akhir Kaprodi.
        // Dosen PA memeriksa mahasiswa bimbingan lebih dahulu, tanpa melewati Kaprodi.
        if ($data['decision'] === 'approve' && $stage === 'kaprodi') {
            $academic = $eligibility->evaluate($application->student, $application, false);
            if (!$academic['configured'] || !$academic['passed']) {
                return back()->withInput()->withErrors([
                    'decision' => 'Persyaratan akademik belum dapat dinyatakan Terpenuhi. Periksa aturan program dan data akademik.',
                ]);
            }

            $activeDocuments = $application->documents->whereNotIn('review_status', ['replaced']);
            $requiredDocRules = RequirementRule::query()
                ->where('is_active', true)
                ->where('is_required', true)
                ->where('requirement_type', 'document')
                ->whereNotNull('document_type')
                ->where(function ($q) use ($application) {
                    $q->whereNull('program_id')->orWhere('program_id', $application->student->program_id);
                })
                ->where(function ($q) use ($application) {
                    $q->whereNull('specialization')->orWhere('specialization', $application->student->specialization);
                })->get();

            // Dokumen yang menjadi kewenangan Unit/Biro diperiksa oleh unit masing-masing.
            $unitDocumentTypes = collect($unitProfiles->all())->pluck('document_types')->flatten()->filter()->unique();
            $kaprodiRules = $requiredDocRules->reject(fn ($rule) => $unitDocumentTypes->contains($rule->document_type));
            $missing = [];
            $notReviewed = [];
            foreach ($kaprodiRules as $rule) {
                $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
                $docsForRule = $activeDocuments->where('document_type', $rule->document_type);
                $eligibleDocs = $docsForRule->whereNotIn('review_status', ['rejected']);
                if ($eligibleDocs->count() < $requiredCount) {
                    $missing[] = $rule->name.' ('.$eligibleDocs->count().'/'.$requiredCount.' berkas)';
                    continue;
                }
                if ($eligibleDocs->where('review_status', 'approved')->count() < $requiredCount) {
                    $notReviewed[] = $rule->name;
                }
            }
            if ($missing) {
                return back()->withInput()->withErrors([
                    'decision' => 'Dokumen wajib belum lengkap: ' . implode(', ', $missing),
                ]);
            }
            if ($notReviewed) {
                return back()->withInput()->withErrors([
                    'decision' => 'Dokumen berikut masih menunggu verifikasi atau belum valid: ' . implode(', ', $notReviewed),
                ]);
            }
        }

        $approve = $data['decision'] === 'approve';
        $to = !$approve ? 'needs_revision' : ($stage === 'dosen_pa' ? 'kaprodi_review' : 'unit_review');

        DB::transaction(function () use ($application, $user, $stage, $expectedStatus, $approve, $to, $data, $activity, $eligibility, $unitProfiles) {
            $lockedApplication = YudisiumApplication::query()
                ->with('student')
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedApplication->status === $expectedStatus, 409, 'Pengajuan sudah berubah atau diproses oleh petugas lain. Muat ulang antrean.');
            abort_unless($this->canReview($user, $lockedApplication), 403, 'Pengajuan berada di luar kewenangan akun Anda.');

            // Kaprodi must re-check the latest academic rules and approved documents
            // while the parent application is locked; pre-validation alone could be stale.
            if ($approve && $stage === 'kaprodi') {
                $lockedStudent = $lockedApplication->student;
                $lockedStudent->load(['program', 'courseResults.course.kotaGroup', 'academicData']);
                $currentAcademicRule = AcademicRule::query()
                    ->where('program_id', $lockedStudent->program_id)
                    ->lockForUpdate()
                    ->first();
                $lockedStudent->program?->setRelation('academicRule', $currentAcademicRule);
                $lockedApplication->setRelation('student', $lockedStudent);

                $currentAcademic = $eligibility->evaluate($lockedStudent, $lockedApplication, false);
                abort_unless($currentAcademic['configured'] && $currentAcademic['passed'], 409,
                    'Aturan atau data akademik berubah saat pemeriksaan. Muat ulang pengajuan dan periksa kembali.');

                $currentDocumentRules = RequirementRule::query()
                    ->where('is_active', true)
                    ->where('is_required', true)
                    ->where('requirement_type', 'document')
                    ->whereNotNull('document_type')
                    ->where(function ($q) use ($lockedStudent) { $q->whereNull('program_id')->orWhere('program_id', $lockedStudent->program_id); })
                    ->where(function ($q) use ($lockedStudent) { $q->whereNull('specialization')->orWhere('specialization', $lockedStudent->specialization); })
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $unitDocumentTypes = collect($unitProfiles->all())->pluck('document_types')->flatten()->filter()->unique();
                $kaprodiRulesNow = $currentDocumentRules->reject(fn ($rule) => $unitDocumentTypes->contains($rule->document_type));
                $lockedDocuments = $lockedApplication->documents()
                    ->whereNotIn('review_status', ['replaced'])
                    ->lockForUpdate()
                    ->get();
                $missingNow = [];
                $notApprovedNow = [];
                foreach ($kaprodiRulesNow as $rule) {
                    $requiredCount = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
                    $matching = $lockedDocuments->where('document_type', $rule->document_type);
                    $eligible = $matching->whereNotIn('review_status', ['rejected']);
                    if ($eligible->count() < $requiredCount) {
                        $missingNow[] = $rule->name.' ('.$eligible->count().'/'.$requiredCount.' berkas)';
                    } elseif ($eligible->where('review_status', 'approved')->count() < $requiredCount) {
                        $notApprovedNow[] = $rule->name;
                    }
                }
                abort_if($missingNow || $notApprovedNow, 409,
                    'Status dokumen berubah saat pemeriksaan. Periksa ulang: '.implode('; ', array_merge($missingNow, $notApprovedNow)));
            }

            $from = $lockedApplication->status;
            ApplicationReview::updateOrCreate(
                ['application_id' => $lockedApplication->id, 'stage' => $stage],
                [
                    'status' => $approve ? 'approved' : 'returned',
                    'reviewer_id' => $user->id,
                    'note' => $data['note'] ?? null,
                    'review_reference' => $data['reference'] ?? null,
                    'reviewed_at' => now(),
                ]
            );

            VerificationResult::create([
                'application_id' => $lockedApplication->id,
                'verifier_id' => $user->id,
                'verifier_type' => $stage,
                'result' => $approve ? 'valid' : 'belum_valid',
                'note' => $data['note'] ?? null,
                'verified_at' => now(),
            ]);

            $lockedApplication->update([
                'status' => $to,
                'return_note' => $approve ? null : $data['note'],
            ]);

            $activity->log(
                $lockedApplication,
                $user->id,
                'verifikasi_' . $stage . '_' . $data['decision'],
                $from,
                $to,
                $data['note'] ?? null
            );
        });

        if (!$approve) {
            $activity->notify($application->student->user, 'Pengajuan Yudisium belum disetujui. Periksa catatan dan lengkapi kembali persyaratan.', $application->id);
            return redirect()->route($stage === 'dosen_pa' ? 'reviews.dosen_pa.index' : 'reviews.kaprodi.index')
                ->with('success', 'Pengajuan dikembalikan kepada mahasiswa dengan catatan perbaikan.');
        }

        if ($stage === 'dosen_pa') {
            $kaprodiIds = UserRole::where('role', 'kaprodi')
                ->where('program_id', $application->student->program_id)
                ->pluck('user_id');
            User::whereIn('id', $kaprodiIds)->where('is_active', true)->get()->each(
                fn ($kaprodi) => $activity->notify($kaprodi, 'Dosen PA telah menyetujui pengajuan. Menunggu persetujuan Kaprodi.', $application->id)
            );
            $activity->notify($application->student->user, 'Pemeriksaan Dosen PA telah selesai. Pengajuan diteruskan kepada Kaprodi.', $application->id);
            return redirect()->route('reviews.dosen_pa.index')->with('success', 'Pemeriksaan Dosen PA selesai. Pengajuan diteruskan kepada Kaprodi.');
        }

        $unitIds = $application->unitApprovals()->pluck('unit_id');
        $unitUserIds = UserRole::query()->where('role', 'admin_unit')->whereIn('unit_id', $unitIds)->pluck('user_id');
        User::whereIn('id', $unitUserIds)->where('is_active', true)->get()->each(
            fn ($unitUser) => $activity->notify($unitUser, 'Kaprodi telah menyetujui pengajuan. Pengajuan menunggu validasi Unit/Biro.', $application->id)
        );
        $activity->notify($application->student->user, 'Kaprodi telah menyetujui pengajuan. Pendaftaran diteruskan ke validasi Unit/Biro Pendidikan.', $application->id);
        return redirect()->route('reviews.kaprodi.index')->with('success', 'Persetujuan Kaprodi berhasil. Pengajuan langsung diteruskan ke validasi Unit/Biro Pendidikan.');
    }

    public function documentDecision(
        Request $request,
        ApplicationDocument $document,
        ApplicationRequirementService $requirements,
        SrsActivityService $activity,
        UnitReviewProfileService $unitProfiles
    ) {
        $user = Auth::user();
        abort_unless($user->role === 'kaprodi', 403);
        $application = $document->application()->with('student')->firstOrFail();
        abort_unless($this->canReview($user, $application), 403);
        abort_unless($application->status === 'kaprodi_review', 409, 'Dokumen hanya dapat diverifikasi pada tahap persetujuan Kaprodi.');

        $unitDocumentTypes = collect($unitProfiles->all())->pluck('document_types')->flatten()->filter()->unique();
        abort_unless(!$unitDocumentTypes->contains($document->document_type), 403, 'Dokumen ini menjadi kewenangan Unit/Biro terkait.');

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($data['decision'] === 'reject' && trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors(['note' => 'Catatan wajib diisi saat dokumen ditolak.']);
        }

        $valid = $data['decision'] === 'approve';
        $from = $application->status;
        $documentName = $document->original_name;

        DB::transaction(function () use ($application, $document, $user, $data, $valid, $requirements, $activity, $documentName, $from) {
            $lockedApplication = YudisiumApplication::query()
                ->with('student')
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedApplication->status === 'kaprodi_review', 409, 'Tahap pengajuan sudah berubah. Muat ulang halaman.');

            $lockedDocument = ApplicationDocument::query()
                ->whereKey($document->id)
                ->where('application_id', $lockedApplication->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedDocument->update([
                'review_status' => $valid ? 'approved' : 'rejected',
                'reviewed_by' => $user->id,
                'review_note' => $data['note'] ?? null,
                'reviewed_at' => now(),
            ]);
            $requirements->updateDocumentStatus($lockedDocument, $valid, $data['note'] ?? null, $user->id);

            VerificationResult::create([
                'application_id' => $lockedApplication->id,
                'verifier_id' => $user->id,
                'verifier_type' => 'kaprodi',
                'result' => $valid ? 'valid' : 'belum_valid',
                'note' => ($valid ? 'Dokumen valid: ' : 'Dokumen belum valid: ') . $documentName . ' ' . ($data['note'] ?? ''),
                'verified_at' => now(),
            ]);

            if (!$valid) {
                $lockedApplication->update([
                    'status' => 'needs_revision',
                    'return_note' => 'Dokumen ' . $documentName . ' perlu diperbaiki: ' . ($data['note'] ?? ''),
                ]);
            }

            $activity->log(
                $lockedApplication,
                $user->id,
                'dokumen_kaprodi_' . $data['decision'],
                $from,
                $lockedApplication->fresh()->status,
                $documentName . ' ' . ($data['note'] ?? '')
            );
        });
        $activity->notify(
            $application->student->user,
            $valid
                ? 'Dokumen ' . $document->original_name . ' telah dinyatakan Valid oleh Kaprodi.'
                : 'Dokumen ' . $document->original_name . ' belum valid. Perbaiki dan unggah ulang. Catatan: ' . ($data['note'] ?? ''),
            $application->id
        );
        return back()->with('success', $valid ? 'Hasil verifikasi dokumen tersimpan.' : 'Dokumen ditolak. Mahasiswa dapat memperbaiki dan mengunggah ulang.');
    }

    private function stageFor(User $user, YudisiumApplication $application): string
    {
        if ($user->role === 'dosen_pa') return 'dosen_pa';
        if ($user->role === 'kaprodi') return 'kaprodi';
        return $application->status === 'dosen_pa_review' ? 'dosen_pa' : 'kaprodi';
    }

    private function canReview(User $user, YudisiumApplication $application): bool
    {
        $application->loadMissing('student');
        if ($user->role === 'dosen_pa') {
            return (int) $application->student->advisor_user_id === (int) $user->id;
        }
        if ($user->role === 'kaprodi') {
            return (int) $application->student->program_id === (int) $user->program_id;
        }
        return false;
    }
}
