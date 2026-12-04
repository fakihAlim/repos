<?php

namespace App\Livewire\Submissions;

use App\Enums\RenderStatus;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Events\SubmissionApproved;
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
#[Title('Formulir Skripsi')]
class SkripsiForm extends Component
{
    use WithFileUploads;

    public ?Submission $submission = null;

    public string $targetNim = '';

    public ?int $targetAuthorId = null;

    public string $targetAuthorName = '';

    /** @var list<array{id: int, nim_nidn: string, name: string, prodi: string}> */
    public array $searchCandidates = [];

    public bool $publishImmediately = false;

    public string $title = '';

    public string $abstract_id = '';

    public string $abstract_en = '';

    public string $keywords = '';

    public int $year;

    public string $advisor_1 = '';

    public string $advisor_2 = '';

    /** @var array<string, mixed> */
    public array $uploads = [];

    public function mount(?Submission $submission = null): void
    {
        $user = Auth::user();
        $this->year = (int) now()->format('Y');

        if ($submission && $submission->exists) {
            abort_unless($submission->type === SubmissionType::Skripsi, 404);
            Gate::authorize('update', $submission);

            $this->submission = $submission->load('files', 'author');
            $this->title = $submission->title;
            $this->abstract_id = (string) $submission->abstract_id;
            $this->abstract_en = (string) $submission->abstract_en;
            $this->keywords = (string) $submission->keywords;
            $this->year = (int) $submission->year;
            $advisors = $submission->advisors ?? [];
            $this->advisor_1 = (string) ($advisors[0] ?? '');
            $this->advisor_2 = (string) ($advisors[1] ?? '');
            $this->targetAuthorId = $submission->author_id;
            $this->targetAuthorName = (string) $submission->author?->name;
            $this->targetNim = (string) $submission->author?->nim_nidn;
        } else {
            Gate::authorize('createSkripsi', Submission::class);
            if (! $user->isStaffOrAdmin()) {
                $this->targetAuthorId = $user->id;
                $this->targetAuthorName = $user->name;
                $this->targetNim = (string) $user->nim_nidn;
            }
        }
    }

    public function updatedTargetAuthorId($value): void
    {
        if (empty($value)) {
            $this->targetAuthorName = '';

            return;
        }

        $student = User::query()->find((int) $value);
        if ($student) {
            $this->targetNim = (string) $student->nim_nidn;
            $this->targetAuthorName = $student->name.($student->prodi ? " ({$student->prodi})" : '');
            $this->searchCandidates = [];
            $this->resetErrorBag('targetNim');
        }
    }

    public function lookupStudent(AcademicApiService $academicApi): void
    {
        $this->resetErrorBag('targetNim');
        $this->searchCandidates = [];
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $query = trim($this->targetNim);
        if ($query === '') {
            $this->addError('targetNim', 'NIM atau nama mahasiswa wajib diisi.');

            return;
        }

        $results = $academicApi->searchPeople($query, UserType::Mahasiswa);
        if ($results->isEmpty()) {
            $this->targetAuthorId = null;
            $this->targetAuthorName = '';
            $this->addError('targetNim', 'Data mahasiswa tidak ditemukan pada API kampus maupun snapshot lokal.');

            return;
        }

        if ($results->count() === 1) {
            $student = $results->first();
            $this->selectCandidate($student->id);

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
        $student = User::query()->find($userId);
        if (! $student) {
            return;
        }

        $this->targetAuthorId = $student->id;
        $this->targetNim = (string) $student->nim_nidn;
        $this->targetAuthorName = $student->name.($student->prodi ? " ({$student->prodi})" : '');
        $this->searchCandidates = [];
        $this->resetErrorBag('targetNim');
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
        $isRevisionMode = $this->submission !== null
            && $this->submission->status === SubmissionStatus::RevisionRequired
            && ! $isStaff;

        $rules = [
            'title' => ['required', 'string', 'max:500'],
            'abstract_id' => ['required', 'string'],
            'abstract_en' => ['nullable', 'string'],
            'keywords' => ['required', 'string', 'max:500'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.((int) now()->year + 1)],
            'advisor_1' => ['required', 'string', 'max:180'],
            'advisor_2' => ['nullable', 'string', 'max:180'],
        ];

        $maxKb = (int) config('repository.max_pdf_size_kb', 20480);
        foreach ($this->sections() as $section) {
            $rules["uploads.{$section->value}"] = ['nullable', 'file', 'mimes:pdf', "max:{$maxKb}"];
        }

        $this->validate($rules);

        if ($isStaff && ! $this->targetAuthorId && trim($this->targetNim) !== '') {
            $matched = $academicApi->searchPeople(trim($this->targetNim), UserType::Mahasiswa);
            if ($matched->count() === 1) {
                $this->selectCandidate($matched->first()->id);
            }
        }

        $authorId = $this->targetAuthorId ?? ($isStaff ? null : $user->id);
        if (! $authorId || ! User::query()->whereKey($authorId)->exists()) {
            throw ValidationException::withMessages([
                'targetNim' => 'Pilih atau cari mahasiswa terlebih dahulu.',
            ]);
        }

        $advisors = array_values(array_filter([
            trim($this->advisor_1),
            trim($this->advisor_2),
        ]));

        if ($this->submission === null) {
            $submission = Submission::query()->create([
                'type' => SubmissionType::Skripsi,
                'author_id' => $authorId,
                'submitted_by_id' => $user->id,
                'title' => trim($this->title),
                'abstract_id' => trim($this->abstract_id),
                'abstract_en' => trim($this->abstract_en) ?: null,
                'keywords' => trim($this->keywords),
                'year' => $this->year,
                'status' => SubmissionStatus::Draft,
                'advisors' => $advisors,
            ]);
            $this->submission = $submission;
        } else {
            $submission = $this->submission;
            if (! $isRevisionMode) {
                $submission->update([
                    'author_id' => $authorId,
                    'title' => trim($this->title),
                    'abstract_id' => trim($this->abstract_id),
                    'abstract_en' => trim($this->abstract_en) ?: null,
                    'keywords' => trim($this->keywords),
                    'year' => $this->year,
                    'advisors' => $advisors,
                ]);
            }
        }

        $existingFiles = $submission->files()->get()->keyBy(fn (DocumentFile $f) => $f->section_type->value);

        foreach ($this->sections() as $section) {
            $uploaded = $this->uploads[$section->value] ?? null;
            if (! $uploaded) {
                continue;
            }

            /** @var DocumentFile|null $existing */
            $existing = $existingFiles->get($section->value);

            if ($isRevisionMode && $existing && $existing->review_status === ReviewStatus::Approved) {
                continue;
            }

            $stored = $pdfValidator->validateAndStore($uploaded, $submission, "uploads.{$section->value}");

            if ($existing) {
                $pdfValidator->deleteStoredFile($existing->storage_disk, $existing->stored_path);
                app(DocumentRenderingService::class)->clearExistingPages($existing);
                $existing->update([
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
                    'access_level' => $section->defaultAccessLevel(),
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
                        'uploads' => 'Unggah minimal satu dokumen PDF sebelum mempublikasikan.',
                    ]);
                }

                $submission->files()->update(['review_status' => ReviewStatus::Approved]);
                $submission->update([
                    'status' => SubmissionStatus::Published,
                    'validated_by_id' => $user->id,
                    'published_at' => $submission->published_at ?? now(),
                ]);
                SubmissionApproved::dispatch($submission->fresh(), $user);
                Cache::forget('repository:home:latest:page1');
                Cache::forget('repository:public:facets');
            } else {
                $workflow->submitForValidation($submission->fresh());
            }
        }

        session()->flash('status_message', $submit ? 'Pengajuan skripsi berhasil dikirim.' : 'Draft skripsi berhasil disimpan.');

        return $this->redirect(route('dashboard'), navigate: false);
    }

    /**
     * @return list<SectionType>
     */
    public function sections(): array
    {
        return SectionType::forSubmissionType(SubmissionType::Skripsi);
    }

    public function render(AcademicApiService $academicApi)
    {
        $existingFiles = $this->submission
            ? $this->submission->files()->get()->keyBy(fn (DocumentFile $f) => $f->section_type->value)
            : collect();

        $isRevisionMode = $this->submission !== null
            && $this->submission->status === SubmissionStatus::RevisionRequired
            && ! Auth::user()->isStaffOrAdmin();

        $isStaff = Auth::user()->isStaffOrAdmin();
        $studentOptions = $isStaff
            ? $academicApi->searchPeople('', UserType::Mahasiswa)
            : collect();

        return view('livewire.submissions.skripsi-form', [
            'sections' => $this->sections(),
            'existingFiles' => $existingFiles,
            'isRevisionMode' => $isRevisionMode,
            'isStaff' => $isStaff,
            'studentOptions' => $studentOptions,
        ]);
    }
}
