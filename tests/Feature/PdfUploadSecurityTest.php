<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Jobs\ProcessDocumentFileJob;
use App\Livewire\Submissions\SkripsiForm;
use App\Models\Submission;
use App\Models\User;
use App\Services\PdfSecurityValidator;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PdfUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Queue::fake();
    }

    private function makeStudent(): User
    {
        $student = User::query()->create([
            'nim_nidn' => '21051088',
            'name' => 'Mahasiswa Uji',
            'email' => '21051088@student.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $student->assignRole('mahasiswa');

        return $student;
    }

    public function test_magic_bytes_validator_rejects_spoofed_non_pdf_file_with_pdf_extension(): void
    {
        $student = $this->makeStudent();
        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Uji Keamanan Upload',
            'keywords' => 'security',
            'year' => 2026,
            'status' => SubmissionStatus::Draft,
        ]);

        $spoofed = UploadedFile::fake()->createWithContent(
            'fake.pdf',
            '<html><body>Not a real PDF document</body></html>'
        );

        $validator = app(PdfSecurityValidator::class);

        $this->expectException(ValidationException::class);
        $validator->validateAndStore($spoofed, $submission, 'uploads.bab_1');
    }

    public function test_livewire_skripsi_form_uploads_multi_chapter_and_enforces_partial_revision(): void
    {
        $student = $this->makeStudent();

        $validPdf1 = UploadedFile::fake()->createWithContent('cover.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $validPdf2 = UploadedFile::fake()->createWithContent('bab1.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        Livewire::actingAs($student)
            ->test(SkripsiForm::class)
            ->set('title', 'Implementasi Repository Kampus')
            ->set('abstract_id', 'Abstrak penelitian Indonesia.')
            ->set('keywords', 'repository, laravel')
            ->set('year', 2026)
            ->set('advisor_1', 'Dr. Ratna Sari')
            ->set('uploads.cover_pengesahan', $validPdf1)
            ->set('uploads.bab_1', $validPdf2)
            ->call('submitWork')
            ->assertRedirect(route('dashboard'));

        $submission = Submission::query()->firstOrFail();
        $this->assertSame(SubmissionStatus::Submitted, $submission->status);
        $this->assertCount(2, $submission->files);
        Queue::assertPushed(ProcessDocumentFileJob::class, 2);

        foreach ($submission->files as $doc) {
            Storage::disk('private')->assertExists($doc->stored_path);
            $this->assertStringStartsWith("documents/{$submission->uuid}/", $doc->stored_path);
        }

        // Simulate staff marking cover as Approved and bab_1 as RevisionRequired
        $cover = $submission->files()->where('section_type', SectionType::CoverPengesahan->value)->firstOrFail();
        $bab1 = $submission->files()->where('section_type', SectionType::Bab1->value)->firstOrFail();

        $cover->update(['review_status' => ReviewStatus::Approved]);
        $bab1->update([
            'review_status' => ReviewStatus::RevisionRequired,
            'revision_note' => 'Perbaiki margin halaman Bab 1.',
        ]);
        $submission->update(['status' => SubmissionStatus::RevisionRequired]);

        $newCoverAttempt = UploadedFile::fake()->createWithContent('cover-new.pdf', "%PDF-1.4\n%%EOF");
        $newBab1 = UploadedFile::fake()->createWithContent('bab1-revisi.pdf', "%PDF-1.4\n%%EOF");

        $oldCoverPath = $cover->stored_path;

        Livewire::actingAs($student)
            ->test(SkripsiForm::class, ['submission' => $submission])
            ->set('uploads.cover_pengesahan', $newCoverAttempt)
            ->set('uploads.bab_1', $newBab1)
            ->call('submitWork')
            ->assertRedirect(route('dashboard'));

        $cover->refresh();
        $bab1->refresh();
        $submission->refresh();

        // Cover stayed locked & unchanged; Bab 1 replaced & reset to Pending
        $this->assertSame($oldCoverPath, $cover->stored_path);
        $this->assertSame(ReviewStatus::Approved, $cover->review_status);
        $this->assertSame('bab1-revisi.pdf', $bab1->original_name);
        $this->assertSame(ReviewStatus::Pending, $bab1->review_status);
        $this->assertSame(SubmissionStatus::Submitted, $submission->status);
    }
}
