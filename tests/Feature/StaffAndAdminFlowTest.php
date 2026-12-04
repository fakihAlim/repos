<?php

namespace Tests\Feature;

use App\Enums\AccessLevel;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Livewire\Admin\SystemSettings;
use App\Livewire\Staff\ReviewSubmission;
use App\Livewire\Staff\ValidationQueue;
use App\Livewire\Submissions\JurnalForm;
use App\Livewire\Submissions\SkripsiForm;
use App\Models\ApiSetting;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StaffAndAdminFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Queue::fake();
        Notification::fake();
    }

    public function test_dosen_can_upload_journal_and_staff_can_review_in_livewire(): void
    {
        $dosen = User::query()->create([
            'nim_nidn' => '0015088502',
            'name' => 'Dr. Ratna Sari, M.Kom.',
            'email' => '0015088502@dosen.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Dosen,
            'is_active' => true,
        ]);
        $dosen->assignRole('dosen');

        $staff = User::query()->create([
            'nim_nidn' => 'STAF001',
            'name' => 'Petugas Perpustakaan',
            'email' => 'perpus@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $staff->assignRole('petugas_perpus');

        $pdf = UploadedFile::fake()->createWithContent('jurnal.pdf', "%PDF-1.4\n%%EOF");

        Livewire::actingAs($dosen)
            ->test(JurnalForm::class)
            ->set('title', 'Optimasi Caching Redis pada Repository Akademik')
            ->set('authors_text', 'Ratna Sari, Ahmad Fauzan')
            ->set('journal_name', 'Jurnal Informatika Nusantara')
            ->set('volume_issue', 'Vol. 12 No. 1')
            ->set('year', 2026)
            ->set('doi_url', 'https://doi.org/10.1234/jin.2026.01')
            ->set('fileVariant', 'fulltext')
            ->set('uploadedFile', $pdf)
            ->call('submitWork')
            ->assertRedirect(route('dashboard'));

        $submission = Submission::query()->where('type', SubmissionType::Jurnal->value)->firstOrFail();
        $file = $submission->files()->firstOrFail();

        Livewire::actingAs($staff)
            ->test(ValidationQueue::class)
            ->assertSee('Optimasi Caching Redis pada Repository Akademik');

        Livewire::actingAs($staff)
            ->test(ReviewSubmission::class, ['submission' => $submission])
            ->set("fileDecisions.{$file->id}.review_status", ReviewStatus::Approved->value)
            ->set("fileDecisions.{$file->id}.access_level", AccessLevel::Public->value)
            ->call('approveAndPublish')
            ->assertRedirect(route('staff.queue'));

        $submission->refresh();
        $file->refresh();
        $this->assertSame(SubmissionStatus::Published, $submission->status);
        $this->assertSame(AccessLevel::Public, $file->access_level);
    }

    public function test_super_admin_can_update_api_settings_and_petugas_is_blocked_from_modifying_api(): void
    {
        ApiSetting::query()->create([
            'campus_name' => 'Universitas Nusantara',
            'mode' => 'mock',
            'base_url' => 'https://api.kampus.ac.id/v1',
            'timeout_seconds' => 5,
            'is_enabled' => true,
        ]);

        $admin = User::query()->create([
            'nim_nidn' => 'ADMIN001',
            'name' => 'Super Admin',
            'email' => 'admin@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $admin->assignRole('super_admin');

        $petugas = User::query()->create([
            'nim_nidn' => 'STAF001',
            'name' => 'Petugas',
            'email' => 'perpus@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $petugas->assignRole('petugas_perpus');

        Livewire::actingAs($admin)
            ->test(SystemSettings::class)
            ->set('campus_name', 'Universitas Kampus Merdeka')
            ->set('mode', 'live')
            ->set('base_url', 'https://api.merdeka.ac.id/v2')
            ->set('bearer_token', 'new-secret-token')
            ->set('timeout_seconds', 8)
            ->set('ip_whitelist', "10.0.0.1\n192.168.1.10")
            ->call('saveApiSettings')
            ->assertHasNoErrors();

        $setting = ApiSetting::query()->firstOrFail();
        $this->assertSame('Universitas Kampus Merdeka', $setting->campus_name);
        $this->assertSame('new-secret-token', $setting->bearer_token);
        $this->assertSame(['10.0.0.1', '192.168.1.10'], $setting->allowedIps());

        Livewire::actingAs($petugas)
            ->test(SystemSettings::class)
            ->call('saveApiSettings')
            ->assertForbidden();
    }

    public function test_staff_can_search_by_partial_name_and_upload_skripsi_and_jurnal_on_behalf(): void
    {
        $petugas = User::query()->create([
            'nim_nidn' => 'STAF001',
            'name' => 'Petugas Perpustakaan',
            'email' => 'perpus@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $petugas->assignRole('petugas_perpus');

        $skripsiPdf = UploadedFile::fake()->createWithContent('bab1.pdf', "%PDF-1.4\n%%EOF");
        $jurnalPdf = UploadedFile::fake()->createWithContent('jurnal.pdf', "%PDF-1.4\n%%EOF");

        Livewire::actingAs($petugas)
            ->test(SkripsiForm::class)
            ->set('targetNim', 'ahmad')
            ->call('lookupStudent')
            ->assertSet('targetNim', '2105101001')
            ->set('title', 'Skripsi Upload Atas Nama')
            ->set('abstract_id', 'Abstrak singkat skripsi.')
            ->set('keywords', 'uji, skripsi')
            ->set('year', 2026)
            ->set('advisor_1', 'Dr. Ratna Sari, M.Kom.')
            ->set('publishImmediately', true)
            ->set('uploads.bab_1', $skripsiPdf)
            ->call('submitWork')
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('submissions', [
            'title' => 'Skripsi Upload Atas Nama',
            'status' => SubmissionStatus::Published->value,
        ]);

        Livewire::actingAs($petugas)
            ->test(JurnalForm::class)
            ->set('targetNidn', 'ratna')
            ->call('lookupLecturer')
            ->assertSet('targetNidn', '0015088502')
            ->set('title', 'Jurnal Upload Atas Nama')
            ->set('journal_name', 'Jurnal UVERS')
            ->set('year', 2026)
            ->set('publishImmediately', true)
            ->set('uploadedFile', $jurnalPdf)
            ->call('submitWork')
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('submissions', [
            'title' => 'Jurnal Upload Atas Nama',
            'status' => SubmissionStatus::Published->value,
        ]);
    }
}
