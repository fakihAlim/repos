<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Livewire\Admin\PortalSettings;
use App\Livewire\Admin\SystemSettings;
use App\Livewire\Dashboard\UserDashboard;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use App\Services\PdfSecurityValidator;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class SecurityHardeningAndUxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_security_headers_and_admin_ip_whitelist_are_enforced(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertHeader('X-Content-Type-Options', 'nosniff');
        $home->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertNotEmpty($home->headers->get('Content-Security-Policy'));

        $admin = User::query()->create([
            'nim_nidn' => 'ADMIN01',
            'name' => 'Admin',
            'email' => 'admin01@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $admin->assignRole('super_admin');

        config()->set('repository.admin_ip_whitelist', '10.99.99.1');
        $this->actingAs($admin)->get(route('admin.settings'))->assertForbidden();

        config()->set('repository.admin_ip_whitelist', '127.0.0.1');
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
    }

    public function test_pdf_validator_rejects_embedded_javascript_beyond_first_kilobyte(): void
    {
        $student = User::query()->create([
            'nim_nidn' => '21051099',
            'name' => 'Mhs Uji',
            'email' => 'mhs99@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'PDF JS Check',
            'keywords' => 'pdf',
            'year' => 2026,
            'status' => SubmissionStatus::Draft,
        ]);

        $padding = str_repeat(' ', 2048);
        $maliciousPdf = UploadedFile::fake()->createWithContent(
            'evil.pdf',
            "%PDF-1.4\n{$padding}\n1 0 obj << /OpenAction << /S /JavaScript /JS (app.alert(1)) >> >> endobj\n%%EOF"
        );

        $this->expectException(ValidationException::class);
        app(PdfSecurityValidator::class)->validateAndStore($maliciousPdf, $submission, 'uploads.bab_1');
    }

    public function test_portal_rejects_javascript_urls_and_system_settings_blocks_ssrf_urls(): void
    {
        $admin = User::query()->create([
            'nim_nidn' => 'ADMIN02',
            'name' => 'Admin Two',
            'email' => 'admin02@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $admin->assignRole('super_admin');

        Livewire::actingAs($admin)
            ->test(PortalSettings::class)
            ->set('topMenus', [['label' => 'XSS', 'url' => 'javascript:alert(1)']])
            ->set('faqItems', [['question' => 'Q', 'answer' => 'A']])
            ->call('saveMenusAndFaq')
            ->assertHasErrors('topMenus.0.url');

        Livewire::actingAs($admin)
            ->test(SystemSettings::class)
            ->set('campus_name', 'Kampus')
            ->set('mode', 'live')
            ->set('base_url', 'http://169.254.169.254/latest/meta-data')
            ->set('timeout_seconds', 5)
            ->call('saveApiSettings')
            ->assertHasErrors('base_url');
    }

    public function test_auth_events_logged_and_draft_deletion_and_citation_work(): void
    {
        $student = User::query()->create([
            'nim_nidn' => '2105101001',
            'name' => 'Ahmad Fauzan',
            'email' => '2105101001@student.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $student->assignRole('mahasiswa');

        $this->post('/login', ['identifier' => '2105101001', 'password' => 'wrong-pass']);
        $this->assertTrue(Activity::query()->where('log_name', 'auth')->where('description', 'Percobaan login gagal')->exists());

        $this->post('/login', ['identifier' => '2105101001', 'password' => 'password123'])->assertRedirect('/dashboard');
        $this->assertTrue(Activity::query()->where('log_name', 'auth')->where('description', 'Pengguna berhasil login')->exists());

        $draft = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Draft Uji Hapus',
            'keywords' => 'draft',
            'year' => 2026,
            'status' => SubmissionStatus::Draft,
        ]);

        Storage::disk('private')->put("documents/{$draft->uuid}/test.pdf", '%PDF-1.4');
        DocumentFile::query()->create([
            'submission_id' => $draft->id,
            'section_type' => 'bab_1',
            'sort_order' => 3,
            'storage_disk' => 'private',
            'stored_path' => "documents/{$draft->uuid}/test.pdf",
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 8,
        ]);

        Livewire::actingAs($student)
            ->test(UserDashboard::class)
            ->call('deleteDraft', $draft->uuid);

        $this->assertDatabaseMissing('submissions', ['id' => $draft->id]);
        Storage::disk('private')->assertMissing("documents/{$draft->uuid}/test.pdf");

        $published = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Karya Sitasi',
            'keywords' => 'sitasi',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('works.show', $published->uuid))
            ->assertOk()
            ->assertSee('Salin APA')
            ->assertSee('Salin BibTeX');
    }
}
