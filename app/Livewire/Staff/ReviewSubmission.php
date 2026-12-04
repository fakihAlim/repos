<?php

namespace App\Livewire\Staff;

use App\Enums\AccessLevel;
use App\Enums\ReviewStatus;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Services\SubmissionWorkflowService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Validasi Karya Ilmiah')]
class ReviewSubmission extends Component
{
    public Submission $submission;

    /** @var array<int, array{review_status: string, revision_note: string, access_level: string, embargo_until: string}> */
    public array $fileDecisions = [];

    public function mount(Submission $submission): void
    {
        Gate::authorize('validate', $submission);

        $this->submission = $submission->load(['author', 'submittedBy', 'files', 'certificate']);

        foreach ($this->submission->files as $file) {
            $this->fileDecisions[$file->id] = [
                'review_status' => $file->review_status->value,
                'revision_note' => (string) ($file->revision_note ?? ''),
                'access_level' => $file->access_level->value,
                'embargo_until' => $file->embargo_until ? $file->embargo_until->format('Y-m-d') : '',
            ];
        }
    }

    public function requestRevision(SubmissionWorkflowService $workflow): mixed
    {
        $workflow->validateByStaff(
            $this->submission,
            Auth::user(),
            SubmissionStatus::RevisionRequired,
            $this->fileDecisions
        );

        session()->flash('status_message', 'Status diubah menjadi Perlu Revisi.');

        return $this->redirect(route('staff.queue'), navigate: false);
    }

    public function approveAndPublish(SubmissionWorkflowService $workflow): mixed
    {
        $workflow->validateByStaff(
            $this->submission,
            Auth::user(),
            SubmissionStatus::Published,
            $this->fileDecisions
        );

        session()->flash('status_message', 'Karya disetujui dan dipublikasikan.');

        return $this->redirect(route('staff.queue'), navigate: false);
    }

    public function rejectSubmission(SubmissionWorkflowService $workflow): mixed
    {
        $workflow->validateByStaff(
            $this->submission,
            Auth::user(),
            SubmissionStatus::Rejected,
            $this->fileDecisions
        );

        session()->flash('status_message', 'Pengajuan ditolak.');

        return $this->redirect(route('staff.queue'), navigate: false);
    }

    public function render()
    {
        return view('livewire.staff.review-submission', [
            'accessLevels' => AccessLevel::cases(),
            'reviewStatuses' => ReviewStatus::cases(),
        ]);
    }
}
