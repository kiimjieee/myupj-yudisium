<?php

namespace App\Services;

use App\Models\ApplicationDocument;
use App\Models\RequirementFulfillment;
use App\Models\RequirementRule;
use App\Models\YudisiumApplication;

class ApplicationRequirementService
{
    public function initialize(YudisiumApplication $application, bool $academicSourceConfirmed = false): void
    {
        $this->syncRules($application, $academicSourceConfirmed);
    }

    /** Add newly-created active rules to an existing draft without resetting prior decisions. */
    public function syncRules(YudisiumApplication $application, bool $academicSourceConfirmed = false): void
    {
        $student = $application->student()->with('program')->firstOrFail();
        $rules = $this->rulesFor($student->program_id, $student->specialization)->get();

        foreach ($rules as $rule) {
            $initialStatus = $rule->requirement_type === 'document'
                ? 'belum_terpenuhi'
                : ($academicSourceConfirmed ? 'terpenuhi' : 'perlu_validasi');

            RequirementFulfillment::firstOrCreate(
                ['application_id' => $application->id, 'requirement_rule_id' => $rule->id],
                ['eligibility_status' => $initialStatus, 'note' => null, 'updated_at_status' => now()]
            );

            if ($rule->requirement_type === 'document' && $rule->document_type) {
                $this->refreshDocumentFulfillment($application, $rule);
            }
        }
    }

    public function markDocumentPending(ApplicationDocument $document): void
    {
        $app = $document->application()->with('student')->firstOrFail();
        $rules = $this->rulesFor($app->student->program_id, $app->student->specialization)
            ->where('requirement_type', 'document')
            ->where('document_type', $document->document_type)->get();

        foreach ($rules as $rule) {
            RequirementFulfillment::firstOrCreate(
                ['application_id' => $app->id, 'requirement_rule_id' => $rule->id],
                ['eligibility_status' => 'belum_terpenuhi', 'note' => null, 'updated_at_status' => now()]
            );
            $this->refreshDocumentFulfillment($app, $rule, $document->id);
        }
    }

    public function updateDocumentStatus(ApplicationDocument $document, bool $valid, ?string $note, ?int $actorId): void
    {
        $app = $document->application()->with('student')->firstOrFail();
        $rules = $this->rulesFor($app->student->program_id, $app->student->specialization)
            ->where('requirement_type', 'document')
            ->where('document_type', $document->document_type)->get();

        foreach ($rules as $rule) {
            RequirementFulfillment::firstOrCreate(
                ['application_id' => $app->id, 'requirement_rule_id' => $rule->id],
                ['eligibility_status' => 'belum_terpenuhi', 'note' => null, 'updated_at_status' => now()]
            );
            $this->refreshDocumentFulfillment($app, $rule, $document->id, $actorId);
        }
    }

    private function rulesFor(int $programId, ?string $specialization)
    {
        return RequirementRule::query()->where('is_active', true)
            ->where(function ($q) use ($programId) { $q->whereNull('program_id')->orWhere('program_id', $programId); })
            ->where(function ($q) use ($specialization) { $q->whereNull('specialization')->orWhere('specialization', $specialization); });
    }

    private function refreshDocumentFulfillment(YudisiumApplication $application, RequirementRule $rule, ?int $documentId = null, ?int $actorId = null): void
    {
        $required = max(1, (int) data_get($rule->rule_config, 'required_count', 1));
        $documents = $application->documents()->where('document_type', $rule->document_type)
            ->whereNotIn('review_status', ['replaced'])->orderBy('id')->get();
        $uploaded = $documents->count();
        $approved = $documents->where('review_status', 'approved')->count();
        $rejected = $documents->where('review_status', 'rejected')->count();

        if ($uploaded === 0) {
            $status = 'belum_terpenuhi';
            $message = 'Belum ada dokumen (0/'.$required.').';
        } elseif ($approved >= $required) {
            $status = 'terpenuhi';
            $message = $approved.' dari '.$required.' dokumen telah dinyatakan valid.';
        } elseif ($rejected > 0) {
            $status = 'belum_terpenuhi';
            $message = $approved.'/'.$required.' dokumen valid; ada '.$rejected.' dokumen yang perlu diperbaiki.';
        } elseif ($uploaded < $required) {
            $status = 'perlu_validasi';
            $message = $uploaded.' dari '.$required.' dokumen telah diunggah.';
        } else {
            $status = 'perlu_validasi';
            $message = $approved.' dari '.$required.' dokumen valid; menunggu pemeriksaan.';
        }

        $fulfillment = RequirementFulfillment::where('application_id', $application->id)
            ->where('requirement_rule_id', $rule->id)->first();
        if (!$fulfillment) {
            $fulfillment = RequirementFulfillment::create([
                'application_id' => $application->id,
                'requirement_rule_id' => $rule->id,
                'eligibility_status' => $status,
            ]);
        }
        $latestDocumentId = $documentId ?? $documents->last()?->id;
        $fulfillment->update([
            'document_id' => $latestDocumentId,
            'eligibility_status' => $status,
            'note' => $message,
            'updated_by' => $actorId,
            'updated_at_status' => now(),
        ]);
    }

    public function allRequiredFulfilled(YudisiumApplication $application): bool
    {
        $required = $application->fulfillments()
            ->whereHas('rule', fn ($q) => $q->where('is_required', true)->where('is_active', true))->get();
        return $required->isNotEmpty() && $required->every(fn ($row) => $row->eligibility_status === 'terpenuhi');
    }
}
