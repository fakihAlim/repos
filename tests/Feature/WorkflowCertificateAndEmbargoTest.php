<?php

namespace Tests\Feature;

use App\Enums\AccessLevel;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflowService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class WorkflowCertificateAndEmbargoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Notification::fake();
    }

    public function test_approval_generates_sequential_certificate_with_qr_verification_and_embargo_releases(): void
    {
        $student = User::query()->create([
            'nim_nidn' => '21051055',
            'name' => 'Nadia Putri',
            'email' => '21051055@student.kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'prodi' => 'Sistem Informasi',
            'fakultas' => 'Fakultas Teknik',
            'is_active' => true,
        ]);
        $student->assignRole('mahasiswa');

        $staff = User::query()->create([
            'nim_nidn' => 'STAF099',
            'name' => 'Petugas Validasi',
            'email' => 'staff99@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $staff->assignRole('petugas_perpus');

        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $student->id,
            'submitted_by_id' => $student->id,
            'title' => 'Audit Sistem Repository Terdistribusi',
            'abstract_id' => 'Abstrak uji.',
            'keywords' => 'audit, repository',
            'year' => 2026,
            'status' => SubmissionStatus::Submitted,
        ]);

        $bab2 = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab2,
            'sort_order' => 4,
            'storage_disk' => 'private',
            'stored_path' => 'documents/test/bab2.pdf',
            'original_name' => 'bab2.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 2048,
            'access_level' => AccessLevel::Authenticated,
        ]);

        $workflow = app(SubmissionWorkflowService::class);
        $workflow->validateByStaff($submission, $staff, SubmissionStatus::Published, [
            $bab2->id => [
                'review_status' => ReviewStatus::Approved->value,
                'access_level' => AccessLevel::StaffOnly->value,
                'embargo_until' => now()->subDay()->format('Y-m-d'),
                'revision_note' => '',
            ],
        ]);

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Published, $submission->status);
        $this->assertNotNull($submission->certificate);

        $cert = $submission->certificate;
        $this->assertStringStartsWith('0001/', $cert->certificate_number);
        Storage::disk('private')->assertExists($cert->file_path);

        // Public verification page shows valid status
        $this->get(route('certificates.verify', $cert->uuid))
            ->assertOk()
            ->assertSee('DOKUMEN SAH')
            ->assertSee($cert->certificate_number)
            ->assertSee('Nadia Putri')
            ->assertSee('21051055');

        // Embargo scheduler releases expired embargo to public & writes audit log
        $this->artisan('repository:release-embargoes')
            ->assertSuccessful();

        $bab2->refresh();
        $this->assertSame(AccessLevel::Public, $bab2->access_level);
        $this->assertNull($bab2->embargo_until);
        $this->assertTrue(
            Activity::query()
                ->where('subject_id', $bab2->id)
                ->where('description', 'Akses bab dibuka otomatis setelah masa embargo berakhir')
                ->exists()
        );
    }
}
