<?php

namespace App\Livewire\Submissions;

use App\Enums\AccessLevel;
use App\Enums\RenderStatus;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Jobs\ProcessDocumentFileJob;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use App\Services\AcademicApiService;
use App\Services\DocumentRenderingService;
use App\Services\PdfSecurityValidator;
use App\Services\SubmissionWorkflowService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Formulir Jurnal Dosen')]
class JurnalForm extends Component
{
    use WithFileUploads;

    public ?Submission $submission = null;

    public string $targetNidn = '';

    public ?int $targetAuthorId = null;

    public string $targetAuthorName = '';

    /** @var list<array{id: int, nim_nidn: string, name: string, prodi: string}> */
    public array $searchCandidates = [];

    public bool $publishImmediately = false;

    public string $title = '';

    public string $authors_text = '';

    public string $journal_name = '';

    public string $volume_issue = '';

    public int $year;

    public string $doi_url = '';

    public string $keywords = '';

    public string $abstract_id = '';

    public string $fileVariant = 'fulltext';

    public mixed $uploadedFile = null;

    public function mount(?Submission $submission = null): void
    {
        $user = Auth::user();
        $this->year = (int) now()->format('Y');

        if ($submission && $submission->exists) {
            abort_unless($submission->type === SubmissionType::Jurnal, 404);
            Gate::authorize('update', $submission);

            $this->submission = $submission->load('files', 'author');
            $this->title = $submission->title;
            $this->authors_text = implode(', ', $submission->authors_list ?? []);
            $this->journal_name = (string) $submission->journal_name;
            $this->volume_issue = (string) $submission->volume_issue;
            $this->year = (int) $submission->year;
            $this->doi_url = (string) $submission->doi_url;
            $this->keywords = (string) $submission->keywords;
            $this->abstract_id = (string) $submission->abstract_id;
            $this->targetAuthorId = $submission->author_id;
            $this->targetAuthorName = (string) $submission->author?->name;
            $this->targetNidn = (string) $submission->author?->nim_nidn;
            $firstFile = $submission->files->first();
            if ($firstFile) {
                $this->fileVariant = $firstFile->section_type->value;
            }
        } else {
            Gate::authorize('createJurnal', Submission::class);
            if (! $user->isStaffOrAdmin()) {
                $this->targetAuthorId = $user->id;
                $this->targetAuthorName = $user->name;
                $this->targetNidn = (string) $user->nim_nidn;
                $this->authors_text = $user->name;
            }
        }
    }

    public function updatedTargetAuthorId($value): void
    {
        if (empty($value)) {
            $this->targetAuthorName = '';

            return;
        }

        $lecturer = User::query()->find((int) $value);
        if ($lecturer) {
            $this->targetNidn = (string) $lecturer->nim_nidn;
            $this->targetAuthorName = $lecturer->name.($lecturer->prodi ? " ({$lecturer->prodi})" : '');
            if (trim($this->authors_text) === '') {
                $this->authors_text = $lecturer->name;
            }
            $this->searchCandidates = [];
            $this->resetErrorBag('targetNidn');
        }
    }

    public function lookupLecturer(AcademicApiService $academicApi): void
    {
        $this->resetErrorBag('targetNidn');
        $this->searchCandidates = [];
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $query = trim($this->targetNidn);
        if ($query === '') {
            $this->addError('targetNidn', 'NIDN atau nama dosen wajib diisi.');

            return;
        }

        $results = $academicApi->searchPeople($query, UserType::Dosen);
        if ($results->isEmpty()) {
            $this->targetAuthorId = null;
            $this->targetAuthorName = '';
            $this->addError('targetNidn', 'Data dosen tidak ditemukan pada API kampus maupun snapshot lokal.');

            return;
        }

        if ($results->count() === 1) {
            $this->selectCandidate($results->first()->id);

            return;
        }

        $this->searchCandidates = $results->map(fn (User $u) => [
            'id' => $u->id,
            'nim_nidn' => (string) $u->nim_nidn,
            'name' => $u->name,
            'prodi' => (string) ($u->prodi ?? '-'),
        ])->values()->all();
    }

    public function selectCandidate(int $userId): void
    {
        $lecturer = User::query()->find($userId);
        if (! $lecturer) {
            return;
        }

        $this->targetAuthorId = $lecturer->id;
        $this->targetNidn = (string) $lecturer->nim_nidn;
        $this->targetAuthorName = $lecturer->name.($lecturer->prodi ? " ({$lecturer->prodi})" : '');
        if (trim($this->authors_text) === '') {
            $this->authors_text = $lecturer->name;
        }
        $this->searchCandidates = [];
        $this->resetErrorBag('targetNidn');
    }

    public function saveDraft(
        AcademicApiService $academicApi,
        PdfSecurityValidator $pdfValidator,
        SubmissionWorkflowService $workflow
    ): mixed {
        return $this->persist(false, $academicApi, $pdfValidator, $workflow);
    }

    public function submitWork(
        AcademicApiService $academicApi,
        PdfSecurityValidator $pdfValidator,
        SubmissionWorkflowService $workflow
    ): mixed {
        return $this->persist(true, $academicApi, $pdfValidator, $workflow);
    }

    private function persist(
        bool $submit,
        AcademicApiService $academicApi,
        PdfSecurityValidator $pdfValidator,
        SubmissionWorkflowService $workflow
    ): mixed {
        $user = Auth::user();
        $isStaff = $user->isStaffOrAdmin();
        $maxKb = (int) config('repository.max_pdf_size_kb', 20480);

        $this->validate([
            'title' => ['required', 'string', 'max:500'],
            'authors_text' => ['required', 'string', 'max:1000'],
            'journal_name' => ['required', 'string', 'max:255'],
            'volume_issue' => ['nullable', 'string', 'max:120'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.((int) now()->year + 1)],
            'doi_url' => ['nullable', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'abstract_id' => ['nullable', 'string'],
            'fileVariant' => ['required', 'in:fulltext,preprint'],
            'uploadedFile' => ['nullable', 'file', 'mimes:pdf', "max:{$maxKb}"],
        ]);

        if ($isStaff && ! $this->targetAuthorId && trim($this->targetNidn) !== '') {
            $matched = $academicApi->searchPeople(trim($this->targetNidn), UserType::Dosen);
            if ($matched->count() === 1) {
                $this->selectCandidate($matched->first()->id);
            }
        }

        $authorId = $this->targetAuthorId ?? ($isStaff ? null : $user->id);
        if (! $authorId || ! User::query()->whereKey($authorId)->exists()) {
            throw ValidationException::withMessages([
                'targetNidn' => 'Pilih atau cari dosen terlebih dahulu.',
            ]);
        }

        $authorsList = array_values(array_filter(array_map('trim', explode(',', $this->authors_text))));

        $payload = [
            'type' => SubmissionType::Jurnal,
            'author_id' => $authorId,
            'title' => trim($this->title),
            'abstract_id' => trim($this->abstract_id) ?: null,
            'keywords' => trim($this->keywords) ?: null,
            'year' => $this->year,
            'authors_list' => $authorsList,
            'journal_name' => trim($this->journal_name),
            'volume_issue' => trim($this->volume_issue) ?: null,
            'doi_url' => trim($this->doi_url) ?: null,
        ];

        if ($this->submission === null) {
            $submission = Submission::query()->create(array_merge($payload, [
                'submitted_by_id' => $user->id,
                'status' => SubmissionStatus::Draft,
            ]));
            $this->submission = $submission;
        } else {
            $submission = $this->submission;
            $submission->update($payload);
        }

        if ($this->uploadedFile) {
            $section = SectionType::from($this->fileVariant);
            $stored = $pdfValidator->validateAndStore($this->uploadedFile, $submission, 'uploadedFile');

            $existing = $submission->files()->first();
            if ($existing) {
                $pdfValidator->deleteStoredFile($existing->storage_disk, $existing->stored_path);
                app(DocumentRenderingService::class)->clearExistingPages($existing);
                $existing->update([
                    'section_type' => $section,
                    'sort_order' => $section->sortOrder(),
                    'storage_disk' => $stored['storage_disk'],
                    'stored_path' => $stored['stored_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'review_status' => ReviewStatus::Pending,
                    'revision_note' => null,
                    'page_count' => 0,
                    'render_status' => RenderStatus::Pending,
                ]);
                $docFile = $existing;
            } else {
                $docFile = DocumentFile::query()->create([
                    'submission_id' => $submission->id,
                    'section_type' => $section,
                    'sort_order' => $section->sortOrder(),
                    'storage_disk' => $stored['storage_disk'],
                    'stored_path' => $stored['stored_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'access_level' => $section === SectionType::Preprint ? AccessLevel::Public : AccessLevel::Authenticated,
                    'review_status' => $isStaff && $this->publishImmediately ? ReviewStatus::Approved : ReviewStatus::Pending,
                    'render_status' => RenderStatus::Pending,
                ]);
            }

            ProcessDocumentFileJob::dispatch($docFile->id);
        }

        if ($submit) {
            if ($isStaff && $this->publishImmediately) {
                if ($submission->files()->count() === 0) {
                    throw ValidationException::withMessages([
                        'uploadedFile' => 'Unggah file PDF jurnal terlebih dahulu.',
                    ]);
                }
                $submission->files()->update(['review_status' => ReviewStatus::Approved]);
                $submission->update([
                    'status' => SubmissionStatus::Published,
                    'validated_by_id' => $user->id,
                    'published_at' => $submission->published_at ?? now(),
                ]);
                Cache::forget('repository:home:latest:page1');
                Cache::forget('repository:public:facets');
            } else {
                $workflow->submitForValidation($submission->fresh());
            }
        }

        session()->flash('status_message', $submit ? 'Pengajuan jurnal berhasil dikirim.' : 'Draft jurnal berhasil disimpan.');

        return $this->redirect(route('dashboard'), navigate: false);
    }

    public function render(AcademicApiService $academicApi)
    {
        $isStaff = Auth::user()->isStaffOrAdmin();
        $lecturerOptions = $isStaff
            ? $academicApi->searchPeople('', UserType::Dosen)
            : collect();

        return view('livewire.submissions.jurnal-form', [
            'existingFile' => $this->submission?->files()->first(),
            'isStaff' => $isStaff,
            'lecturerOptions' => $lecturerOptions,
        ]);
    }
}
