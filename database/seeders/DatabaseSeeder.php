<?php

namespace Database\Seeders;

use App\Enums\AccessLevel;
use App\Enums\RenderStatus;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Models\ApiSetting;
use App\Models\DocumentFile;
use App\Models\Faculty;
use App\Models\PortalSetting;
use App\Models\Submission;
use App\Models\User;
use App\Services\CertificateGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        ApiSetting::query()->firstOrCreate([], [
            'campus_name' => config('repository.campus_name'),
            'mode' => config('repository.academic_api.mode', 'mock'),
            'base_url' => config('repository.academic_api.base_url'),
            'timeout_seconds' => config('repository.academic_api.timeout', 5),
            'is_enabled' => true,
        ]);

        $portalRow = PortalSetting::query()->first();
        if ($portalRow) {
            $portalRow->update(PortalSetting::defaults());
        } else {
            PortalSetting::query()->create(PortalSetting::defaults());
        }
        PortalSetting::clearCache();

        $defaultFaculties = [
            ['FT', 'Fakultas Teknik', 'Teknik Informatika, Sistem Informasi, Teknik Elektro, dan Teknik Sipil.', 1],
            ['FEB', 'Fakultas Ekonomi dan Bisnis', 'Manajemen, Akuntansi, dan Ilmu Ekonomi.', 2],
            ['FH', 'Fakultas Hukum', 'Ilmu Hukum dan Hukum Bisnis.', 3],
            ['FMIPA', 'Fakultas Matematika dan Ilmu Pengetahuan Alam', 'Matematika, Fisika, Kimia, dan Biologi.', 4],
            ['FISIP', 'Fakultas Ilmu Sosial dan Ilmu Politik', 'Ilmu Komunikasi, Hubungan Internasional, dan Administrasi Publik.', 5],
        ];

        foreach ($defaultFaculties as [$code, $name, $desc, $order]) {
            Faculty::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => $desc,
                    'sort_order' => $order,
                    'is_active' => true,
                ]
            );
        }

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'admin@kampus.ac.id'],
            [
                'nim_nidn' => 'ADMIN001',
                'name' => 'Super Admin Repository',
                'password' => Hash::make('AdminRepo#2026'),
                'user_type' => UserType::Staff,
                'prodi' => 'Pusat Sistem Informasi',
                'fakultas' => 'Rektorat',
                'is_active' => true,
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        $petugas = User::query()->updateOrCreate(
            ['email' => 'perpus@kampus.ac.id'],
            [
                'nim_nidn' => 'STAF001',
                'name' => 'Petugas Perpustakaan',
                'password' => Hash::make('PerpusRepo#2026'),
                'user_type' => UserType::Staff,
                'prodi' => 'UPT Perpustakaan',
                'fakultas' => 'Unit Pelaksana Teknis',
                'is_active' => true,
            ]
        );
        $petugas->syncRoles(['petugas_perpus']);

        $dummyStudents = [
            ['2105101001', 'Ahmad Fauzan', 'Teknik Informatika', 'Fakultas Teknik', 2021],
            ['2105101002', 'Siti Rahmawati', 'Sistem Informasi', 'Fakultas Teknik', 2021],
            ['2105101003', 'Bagas Pratama', 'Teknik Elektro', 'Fakultas Teknik', 2021],
            ['2203102011', 'Nadia Kusuma', 'Manajemen', 'Fakultas Ekonomi dan Bisnis', 2022],
            ['2204103005', 'Rizky Hidayat', 'Ilmu Hukum', 'Fakultas Hukum', 2022],
        ];

        $students = [];
        foreach ($dummyStudents as [$nim, $name, $prodi, $fakultas, $angkatan]) {
            $student = User::query()->updateOrCreate(
                ['nim_nidn' => $nim],
                [
                    'name' => $name,
                    'email' => "{$nim}@student.kampus.ac.id",
                    'password' => Hash::make('password123'),
                    'user_type' => UserType::Mahasiswa,
                    'prodi' => $prodi,
                    'fakultas' => $fakultas,
                    'angkatan' => $angkatan,
                    'is_active' => true,
                    'api_synced_at' => now(),
                ]
            );
            $student->syncRoles(['mahasiswa']);
            $students[$nim] = $student;
        }

        $dummyLecturers = [
            ['0015088502', 'Dr. Ratna Sari, M.Kom.', 'Teknik Informatika', 'Fakultas Teknik'],
            ['0021047901', 'Prof. Dr. Hendra Wijaya, M.T.', 'Teknik Elektro', 'Fakultas Teknik'],
            ['0009118803', 'Dewi Anggraini, S.E., M.M.', 'Manajemen', 'Fakultas Ekonomi dan Bisnis'],
        ];

        $lecturers = [];
        foreach ($dummyLecturers as [$nidn, $name, $prodi, $fakultas]) {
            $lecturer = User::query()->updateOrCreate(
                ['nim_nidn' => $nidn],
                [
                    'name' => $name,
                    'email' => "{$nidn}@dosen.kampus.ac.id",
                    'password' => Hash::make('password123'),
                    'user_type' => UserType::Dosen,
                    'prodi' => $prodi,
                    'fakultas' => $fakultas,
                    'is_active' => true,
                    'api_synced_at' => now(),
                ]
            );
            $lecturer->syncRoles(['dosen']);
            $lecturers[$nidn] = $lecturer;
        }

        if (Submission::query()->count() === 0) {
            $this->seedSampleWorks($students, $lecturers, $petugas);
        }

        $this->seedAdditionalPaginationWorks($students, $lecturers, $petugas);
    }

    /**
     * Top up dummy works to at least 14 published items so pagination (10/page) is immediately testable.
     *
     * @param  array<string, User>  $students
     * @param  array<string, User>  $lecturers
     */
    private function seedAdditionalPaginationWorks(array $students, array $lecturers, User $petugas): void
    {
        if (Submission::query()->published()->count() >= 14) {
            return;
        }

        $disk = (string) config('repository.storage_disk', 'private');
        $samplePdf = Pdf::loadHTML('<h2>Dokumen Percobaan Repository</h2><p>Konten contoh untuk pengujian pagination.</p>')->output();

        $extraItems = [
            ['skripsi', '2105101002', 'Sistem Informasi Monitoring Tugas Akhir Mahasiswa Berbasis Web', ['Dr. Ratna Sari, M.Kom.'], null, null, null, 2026],
            ['jurnal', '0021047901', 'Implementasi Deteksi Anomali Lalu Lintas Jaringan Kampus Secara Real-Time', null, ['Prof. Dr. Hendra Wijaya, M.T.', 'Dr. Ratna Sari, M.Kom.'], 'Jurnal Sistem Cerdas UVERS', 'Vol. 5 No. 1', 2026],
            ['skripsi', '2105101003', 'Penerapan Algoritma Klasifikasi untuk Pemetaan Minat Topik Skripsi', ['Prof. Dr. Hendra Wijaya, M.T.', 'Dr. Ratna Sari, M.Kom.'], null, null, null, 2025],
            ['skripsi', '2203102011', 'Analisis Pengaruh Literasi Digital terhadap Kinerja Usaha Mikro di Batam', ['Dewi Anggraini, S.E., M.M.'], null, null, null, 2025],
            ['jurnal', '0009118803', 'Strategi Transformasi Layanan Perpustakaan Digital di Perguruan Tinggi', null, ['Dewi Anggraini, S.E., M.M.'], 'Jurnal Manajemen & Bisnis', 'Vol. 11 No. 2', 2025],
            ['skripsi', '2204103005', 'Perlindungan Hak Cipta Karya Ilmiah Mahasiswa pada Repository Terbuka', ['Dr. Ratna Sari, M.Kom.'], null, null, null, 2025],
            ['skripsi', '2105101001', 'Perbandingan Efisiensi Kompresi Gambar WebP dan PNG pada Arsip Digital', ['Dr. Ratna Sari, M.Kom.'], null, null, null, 2024],
            ['jurnal', '0015088502', 'Standarisasi Pertukaran Metadata OAI-PMH untuk Indeksasi Google Scholar', null, ['Dr. Ratna Sari, M.Kom.'], 'Jurnal Informatika Terapan', 'Vol. 9 No. 3', 2024],
            ['skripsi', '2105101002', 'Rancang Bangun Sistem Antrean Validasi Dokumen Elektronik Perpustakaan', ['Dr. Ratna Sari, M.Kom.', 'Dewi Anggraini, S.E., M.M.'], null, null, null, 2024],
            ['skripsi', '2105101003', 'Keamanan Penyimpanan Berkas PDF Menggunakan Signed URL Berbatas Waktu', ['Prof. Dr. Hendra Wijaya, M.T.'], null, null, null, 2024],
            ['jurnal', '0021047901', 'Arsitektur Micro-Caching untuk Portal Perpustakaan Akademik Skala Menengah', null, ['Prof. Dr. Hendra Wijaya, M.T.'], 'Jurnal Teknik Komputer', 'Vol. 7 No. 1', 2024],
            ['skripsi', '2203102011', 'Evaluasi Efektivitas Katalog Digital terhadap Kecepatan Pencarian Referensi', ['Dewi Anggraini, S.E., M.M.'], null, null, null, 2024],
        ];

        foreach ($extraItems as $idx => [$type, $authorCode, $title, $advisors, $authorsList, $journalName, $volumeIssue, $year]) {
            if (Submission::query()->where('title', $title)->exists()) {
                continue;
            }

            $author = $type === 'skripsi' ? $students[$authorCode] : $lecturers[$authorCode];

            $submission = Submission::query()->create([
                'type' => SubmissionType::from($type),
                'author_id' => $author->id,
                'submitted_by_id' => $author->id,
                'title' => $title,
                'abstract_id' => 'Ringkasan penelitian mengenai '.strtolower($title).'.',
                'keywords' => 'repository, penelitian, '.$year,
                'year' => $year,
                'status' => SubmissionStatus::Published,
                'advisors' => $advisors,
                'authors_list' => $authorsList,
                'journal_name' => $journalName,
                'volume_issue' => $volumeIssue,
                'validated_by_id' => $petugas->id,
                'published_at' => now()->subDays($idx + 3),
            ]);

            $section = $type === 'skripsi' ? SectionType::Bab1 : SectionType::Fulltext;
            $path = "documents/{$submission->uuid}/".Str::uuid().'.pdf';
            Storage::disk($disk)->put($path, $samplePdf);

            DocumentFile::query()->create([
                'submission_id' => $submission->id,
                'section_type' => $section,
                'sort_order' => $section->sortOrder(),
                'storage_disk' => $disk,
                'stored_path' => $path,
                'original_name' => $section->value.'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => strlen($samplePdf),
                'access_level' => AccessLevel::Public,
                'review_status' => ReviewStatus::Approved,
                'page_count' => 1,
                'render_status' => RenderStatus::Pending,
            ]);
        }
    }

    /**
     * @param  array<string, User>  $students
     * @param  array<string, User>  $lecturers
     */
    private function seedSampleWorks(array $students, array $lecturers, User $petugas): void
    {
        $disk = (string) config('repository.storage_disk', 'private');

        $skripsi1 = Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $students['2105101001']->id,
            'submitted_by_id' => $students['2105101001']->id,
            'title' => 'Rancang Bangun Sistem Repository Ilmiah Kampus Berbasis Kontrol Akses Granular',
            'abstract_id' => 'Penelitian ini merancang sistem repository ilmiah kampus yang memisahkan kontrol akses per bab untuk melindungi kekayaan intelektual mahasiswa.',
            'abstract_en' => 'This study designs a campus scientific repository with per-chapter granular access control to protect student intellectual property.',
            'keywords' => 'repository kampus, rbac, laravel, keamanan dokumen',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'advisors' => ['Dr. Ratna Sari, M.Kom.', 'Prof. Dr. Hendra Wijaya, M.T.'],
            'validated_by_id' => $petugas->id,
            'published_at' => now()->subDays(2),
        ]);

        foreach ([
            [SectionType::CoverPengesahan, AccessLevel::Public],
            [SectionType::Abstrak, AccessLevel::Public],
            [SectionType::Bab1, AccessLevel::Public],
            [SectionType::Bab2, AccessLevel::Authenticated],
            [SectionType::Bab3, AccessLevel::StaffOnly],
        ] as [$section, $access]) {
            $pdfBytes = Pdf::loadHTML("<h2>{$section->label()}</h2><p>{$skripsi1->title}</p><p>Dokumen contoh percobaan Repository Kampus.</p>")->output();
            $path = "documents/{$skripsi1->uuid}/".Str::uuid().'.pdf';
            Storage::disk($disk)->put($path, $pdfBytes);

            DocumentFile::query()->create([
                'submission_id' => $skripsi1->id,
                'section_type' => $section,
                'sort_order' => $section->sortOrder(),
                'storage_disk' => $disk,
                'stored_path' => $path,
                'original_name' => $section->value.'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdfBytes),
                'access_level' => $access,
                'review_status' => ReviewStatus::Approved,
                'page_count' => 1,
                'render_status' => RenderStatus::Pending,
            ]);
        }

        app(CertificateGeneratorService::class)->generateForSubmission($skripsi1, $petugas);

        $jurnal1 = Submission::query()->create([
            'type' => SubmissionType::Jurnal,
            'author_id' => $lecturers['0015088502']->id,
            'submitted_by_id' => $lecturers['0015088502']->id,
            'title' => 'Optimasi Performa Pencarian Metadata Akademik Menggunakan Indeks Terstruktur dan Cache Redis',
            'abstract_id' => 'Artikel ini membahas strategi caching dan pengindeksan metadata karya ilmiah untuk menjaga waktu muat di bawah 300 milidetik.',
            'keywords' => 'redis cache, metadata akademik, oai-pmh',
            'year' => 2026,
            'status' => SubmissionStatus::Published,
            'authors_list' => ['Dr. Ratna Sari, M.Kom.', 'Prof. Dr. Hendra Wijaya, M.T.'],
            'journal_name' => 'Jurnal Teknologi Informasi Nusantara',
            'volume_issue' => 'Vol. 8 No. 2',
            'doi_url' => 'https://doi.org/10.1234/jtin.2026.082',
            'validated_by_id' => $petugas->id,
            'published_at' => now()->subDay(),
        ]);

        $jurnalPdf = Pdf::loadHTML("<h2>Fulltext Jurnal</h2><p>{$jurnal1->title}</p>")->output();
        $jurnalPath = "documents/{$jurnal1->uuid}/".Str::uuid().'.pdf';
        Storage::disk($disk)->put($jurnalPath, $jurnalPdf);

        DocumentFile::query()->create([
            'submission_id' => $jurnal1->id,
            'section_type' => SectionType::Fulltext,
            'sort_order' => 1,
            'storage_disk' => $disk,
            'stored_path' => $jurnalPath,
            'original_name' => 'fulltext-jurnal.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($jurnalPdf),
            'access_level' => AccessLevel::Public,
            'review_status' => ReviewStatus::Approved,
            'page_count' => 1,
            'render_status' => RenderStatus::Pending,
        ]);

        Submission::query()->create([
            'type' => SubmissionType::Skripsi,
            'author_id' => $students['2105101002']->id,
            'submitted_by_id' => $students['2105101002']->id,
            'title' => 'Evaluasi Usability Sistem Informasi Akademik pada Perangkat Mobile',
            'abstract_id' => 'Studi ini mengevaluasi tingkat keterpakaian antarmuka sistem informasi akademik pada layar ponsel pintar.',
            'keywords' => 'usability, mobile, sistem informasi',
            'year' => 2026,
            'status' => SubmissionStatus::Submitted,
            'advisors' => ['Dr. Ratna Sari, M.Kom.'],
        ]);
    }
}
