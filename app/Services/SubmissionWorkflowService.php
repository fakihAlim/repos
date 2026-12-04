<?php

namespace App\Services;

use App\Enums\AccessLevel;
use App\Enums\ReviewStatus;
use App\Enums\SubmissionStatus;
use App\Events\SubmissionApproved;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionStatusNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmissionWorkflowService
{
    public function submitForValidation(Submission $submission): void
    {
        if (! $submission->status->canAuthorEdit()) {
            throw ValidationException::withMessages([
                'status' => 'Karya dengan status saat ini tidak dapat diajukan ulang.',
            ]);
        }

        if ($submission->files()->count() === 0) {
            throw ValidationException::withMessages([
                'files' => 'Unggah minimal satu dokumen PDF sebelum mengajukan validasi.',
            ]);
        }

        $submission->update(['status' => SubmissionStatus::Submitted]);

        $submission->files()
            ->where('review_status', ReviewStatus::RevisionRequired->value)
            ->update(['review_status' => ReviewStatus::Pending]);
    }

    /**
     * @param  array<int, array{review_status: string, revision_note?: string|null, access_level: string, embargo_until?: string|null}>  $fileDecisions
     */
    public function validateByStaff(
        Submission $submission,
        User $staff,
        SubmissionStatus $targetStatus,
        array $fileDecisions
    ): void {
        if (! in_array($targetStatus, [
            SubmissionStatus::RevisionRequired,
            SubmissionStatus::Published,
            SubmissionStatus::Rejected,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status keputusan validasi tidak valid.',
            ]);
        }

        DB::transaction(function () use ($submission, $staff, $targetStatus, $fileDecisions): void {
            $submission->load('files', 'author');

            $hasRevisionFile = false;

            foreach ($submission->files as $file) {
                $decision = $fileDecisions[$file->id] ?? null;
                if (! is_array($decision)) {
                    continue;
                }

                $reviewStatus = ReviewStatus::tryFrom((string) ($decision['review_status'] ?? '')) ?? $file->review_status;
                $accessLevel = AccessLevel::tryFrom((string) ($decision['access_level'] ?? '')) ?? $file->access_level;
                $note = isset($decision['revision_note']) ? trim((string) $decision['revision_note']) : null;
                $embargo = ! empty($decision['embargo_until']) ? $decision['embargo_until'] : null;

                if ($reviewStatus === ReviewStatus::RevisionRequired) {
                    $hasRevisionFile = true;
                    if ($note === null || $note === '') {
                        throw ValidationException::withMessages([
                            "file_{$file->id}" => "Catatan revisi wajib diisi untuk {$file->section_type->label()}.",
                        ]);
                    }
                }

                $file->update([
                    'review_status' => $targetStatus === SubmissionStatus::Published
                        ? ReviewStatus::Approved
                        : $reviewStatus,
                    'revision_note' => $reviewStatus === ReviewStatus::RevisionRequired ? $note : null,
                    'access_level' => $accessLevel,
                    'embargo_until' => $embargo,
                ]);
            }

            if ($targetStatus === SubmissionStatus::RevisionRequired && ! $hasRevisionFile) {
                throw ValidationException::withMessages([
                    'status' => 'Tandai minimal satu bab sebagai Perlu Revisi beserta catatannya.',
                ]);
            }

            $submission->update([
                'status' => $targetStatus,
                'validated_by_id' => $staff->id,
                'published_at' => $targetStatus === SubmissionStatus::Published
                    ? ($submission->published_at ?? now())
                    : $submission->published_at,
            ]);
        });

        $submission->refresh();

        if ($targetStatus === SubmissionStatus::Published) {
            SubmissionApproved::dispatch($submission, $staff);
            Cache::forget('repository:home:latest:page1');
            Cache::forget('repository:public:facets');
            Cache::forget("repository:work:{$submission->uuid}");
        }

        if ($submission->author) {
            $submission->author->notify(new SubmissionStatusNotification($submission, $targetStatus));
        }
    }
}
