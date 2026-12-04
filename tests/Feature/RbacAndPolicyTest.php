<?php

namespace Tests\Feature;

use App\Enums\AccessLevel;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Models\Certificate;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RbacAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    private function createUserWithRole(string $role, UserType $type): User
    {
        $user = User::query()->create([
            'nim_nidn' => strtoupper(Str::random(8)),
            'name' => "User {$role}",
            'email' => Str::random(6).'@kampus.ac.id',
            'password' => 'password123',
            'user_type' => $type,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_granular_chapter_access_matrix_enforced_and_staff_access_logged(): void
    {
        $mahasiswa = $this->createUserWithRole('mahasiswa', UserType::Mahasiswa);
        $dosen = $this->createUserWithRole('dosen', UserType::Dosen);
        $petugas = $this->createUserWithRole('petugas_perpus', UserType::Staff);
        $admin = $this->createUserWithRole('super_admin', UserType::Staff);

        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $mahasiswa->id,
            'submitted_by_id' => $mahasiswa->id,
            'title' => 'Sistem Keamanan Repository',
            'keywords' => 'keamanan, laravel',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'published_at' => now(),
        ]);

        $publicFile = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab1,
            'sort_order' => 3,
            'storage_disk' => 'private',
            'stored_path' => 'documents/test/bab1.pdf',
            'original_name' => 'bab1.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'access_level' => AccessLevel::Public,
            'page_count' => 1,
        ]);

        $authFile = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab2,
            'sort_order' => 4,
            'storage_disk' => 'private',
            'stored_path' => 'documents/test/bab2.pdf',
            'original_name' => 'bab2.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'access_level' => AccessLevel::Authenticated,
            'page_count' => 1,
        ]);

        $staffFile = DocumentFile::query()->create([
            'submission_id' => $submission->id,
            'section_type' => SectionType::Bab4,
            'sort_order' => 6,
            'storage_disk' => 'private',
            'stored_path' => 'documents/test/bab4.pdf',
            'original_name' => 'bab4.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'access_level' => AccessLevel::StaffOnly,
            'page_count' => 1,
        ]);

        // Guest checks
        $this->get(route('viewer.show', $publicFile->uuid))->assertOk();
        $this->get(route('viewer.show', $authFile->uuid))->assertForbidden();
        $this->get(route('viewer.show', $staffFile->uuid))->assertForbidden();

        // Mahasiswa checks
        $this->actingAs($mahasiswa)->get(route('viewer.show', $authFile->uuid))->assertOk();
        $this->actingAs($mahasiswa)->get(route('viewer.show', $staffFile->uuid))->assertForbidden();

        // Dosen checks
        $this->actingAs($dosen)->get(route('viewer.show', $authFile->uuid))->assertOk();
        $this->actingAs($dosen)->get(route('viewer.show', $staffFile->uuid))->assertForbidden();

        // Petugas & Admin checks + audit log check
        $this->actingAs($petugas)->get(route('viewer.show', $staffFile->uuid))->assertOk();
        $this->actingAs($admin)->get(route('viewer.show', $staffFile->uuid))->assertOk();

        $this->assertTrue(
            Activity::query()
                ->where('causer_id', $petugas->id)
                ->where('subject_id', $staffFile->id)
                ->where('description', 'Mengakses dokumen berstatus khusus petugas')
                ->exists()
        );
    }

    public function test_role_based_submission_creation_and_certificate_download_matrix(): void
    {
        $mahasiswa = $this->createUserWithRole('mahasiswa', UserType::Mahasiswa);
        $dosen = $this->createUserWithRole('dosen', UserType::Dosen);
        $petugas = $this->createUserWithRole('petugas_perpus', UserType::Staff);

        $this->actingAs($mahasiswa)->get(route('submissions.skripsi.create'))->assertOk();
        $this->actingAs($mahasiswa)->get(route('submissions.jurnal.create'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('staff.queue'))->assertForbidden();

        $this->actingAs($dosen)->get(route('submissions.jurnal.create'))->assertOk();
        $this->actingAs($dosen)->get(route('submissions.skripsi.create'))->assertForbidden();

        $this->actingAs($petugas)->get(route('submissions.skripsi.create'))->assertOk();
        $this->actingAs($petugas)->get(route('submissions.jurnal.create'))->assertOk();
        $this->actingAs($petugas)->get(route('staff.queue'))->assertOk();

        $submission = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $mahasiswa->id,
            'submitted_by_id' => $mahasiswa->id,
            'title' => 'Skripsi Valid',
            'keywords' => 'uji',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'published_at' => now(),
        ]);

        Storage::disk('private')->put('certificates/cert-1.pdf', '%PDF-1.4 test');
        $cert = Certificate::query()->create([
            'submission_id' => $submission->id,
            'certificate_number' => '0001/REPO-PERPUS/XII/2026',
            'issued_to_user_id' => $mahasiswa->id,
            'issued_by_user_id' => $petugas->id,
            'file_path' => 'certificates/cert-1.pdf',
            'issued_at' => now(),
        ]);

        $this->actingAs($dosen)->get(route('certificates.download', $cert->uuid))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('certificates.download', $cert->uuid))->assertOk();
        $this->actingAs($petugas)->get(route('certificates.download', $cert->uuid))->assertOk();
    }
}
