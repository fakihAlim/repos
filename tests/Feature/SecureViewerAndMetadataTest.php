<?php

namespace Tests\Feature;

use App\Enums\AccessLevel;
use App\Enums\RenderStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Jobs\ProcessDocumentFileJob;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use App\Services\DocumentRenderingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecureViewerAndMetadataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    public function test_signed_url_streams_watermarked_webp_and_blocks_unsigned_requests(): void
    {
        $student = User::query()->create([
            'nim_nidn' => '21051077',
            'name' => 'Rizky Pratama',
            'email' => '21051077@student.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $student->assignRole('mahasiswa');

        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Deteksi Anomali Jaringan Kampus',
            'abstract_id' => 'Abstrak singkat.',
            'keywords' => 'jaringan, anomali',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'published_at' => now(),
        ]);

        // Generate a real PDF bytes using DomPDF so pdftoppm + GD render a real page
        $pdfBytes = Pdf::loadHTML('<h1>Bab 1 Pendahuluan</h1><p>Konten uji watermark.</p>')->output();
        $storedPath = "documents/{$submission->uuid}/bab1.pdf";
        Storage::disk('private')->put($storedPath, $pdfBytes);

        $file = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab1,
            'sort_order' => 3,
            'storage_disk' => 'private',
            'stored_path' => $storedPath,
            'original_name' => 'bab1.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdfBytes),
            'access_level' => AccessLevel::Public,
        ]);

        app(DocumentRenderingService::class)->processDocumentFile($file);
        $file->refresh();

        $this->assertSame(1, $file->page_count);
        Storage::disk('private')->assertExists($file->pageWebpPath(1));

        // Unsigned request must be rejected with 403
        $this->get(route('documents.page', ['documentFile' => $file->uuid, 'page' => 1]))
            ->assertForbidden();

        // Request signed URL via viewer sign-page in the student's active session
        $signRes = $this->actingAs($student)
            ->postJson(route('documents.sign-page', $file->uuid), ['page' => 1]);
        $signRes->assertOk();
        $signedUrl = $signRes->json('url');
        $sessionCookie = $signRes->getCookie(config('session.cookie'), false);
        $this->assertNotNull($sessionCookie);

        // Same session (sending the exact session cookie like a browser) succeeds and returns watermarked WebP
        $response = $this->actingAs($student)
            ->withUnencryptedCookie($sessionCookie->getName(), (string) $sessionCookie->getValue())
            ->get($signedUrl);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Replaying the same signed URL from a different session (without that cookie) must be rejected with 403
        $this->withUnencryptedCookie($sessionCookie->getName(), 'different-session')
            ->actingAs($student)
            ->get($signedUrl)
            ->assertForbidden();

        // Google Scholar meta tags & OAI-PMH check
        $this->get(route('works.show', $submission->uuid))
            ->assertOk()
            ->assertSee('citation_title', false)
            ->assertSee('citation_pdf_url', false);

        $oaiIdentify = $this->get('/oai-pmh?verb=Identify');
        $oaiIdentify->assertOk();
        $this->assertStringContainsString('application/xml', (string) $oaiIdentify->headers->get('Content-Type'));
        $oaiIdentify->assertSee('Repository Kampus', false);

        $oaiList = $this->get('/oai-pmh?verb=ListRecords&metadataPrefix=oai_dc');
        $oaiList->assertOk();
        $oaiList->assertSee('Deteksi Anomali Jaringan Kampus', false);
    }

    public function test_unrendered_multipage_pdf_renders_only_requested_page_on_demand_without_blocking(): void
    {
        Queue::fake();

        $student = User::query()->create([
            'nim_nidn' => '21051088',
            'name' => 'Pembaca Uji',
            'email' => 'pembaca88@student.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $student->assignRole('mahasiswa');

        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Dokumen Banyak Halaman',
            'keywords' => 'uji',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'published_at' => now(),
        ]);

        $pdfBytes = Pdf::loadHTML('<h1>Halaman 1</h1><div style="page-break-after: always;"></div><h1>Halaman 2</h1><div style="page-break-after: always;"></div><h1>Halaman 3</h1>')->output();
        $storedPath = "documents/{$submission->uuid}/multipage.pdf";
        Storage::disk('private')->put($storedPath, $pdfBytes);

        $file = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab1,
            'sort_order' => 3,
            'storage_disk' => 'private',
            'stored_path' => $storedPath,
            'original_name' => 'multipage.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdfBytes),
            'access_level' => AccessLevel::Public,
            'page_count' => 0,
            'render_status' => RenderStatus::Pending,
        ]);

        $signRes = $this->actingAs($student)
            ->postJson(route('documents.sign-page', $file->uuid), ['page' => 1]);
        $signRes->assertOk()
            ->assertJsonPath('total_pages', 3);

        $sessionCookie = $signRes->getCookie(config('session.cookie'), false);
        $signedUrl = $signRes->json('url');

        $this->actingAs($student)
            ->withUnencryptedCookie($sessionCookie->getName(), (string) $sessionCookie->getValue())
            ->get($signedUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        Storage::disk('private')->assertExists($file->pageWebpPath(1));
        Storage::disk('private')->assertMissing($file->pageWebpPath(2));
        Storage::disk('private')->assertMissing($file->pageWebpPath(3));
        Queue::assertPushed(ProcessDocumentFileJob::class, 1);
    }
}
