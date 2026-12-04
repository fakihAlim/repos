<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\UserType;
use App\Livewire\Admin\PortalSettings;
use App\Models\PortalSetting;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PortalSettingsAndPublicFrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_staff_can_manage_banner_menus_faq_and_footer_and_public_front_renders_without_faculty_list(): void
    {
        $petugas = User::query()->create([
            'nim_nidn' => 'STAF01',
            'name' => 'Petugas Portal',
            'email' => 'portal@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Staff,
            'is_active' => true,
        ]);
        $petugas->assignRole('petugas_perpus');

        $mahasiswa = User::query()->create([
            'nim_nidn' => '21051088',
            'name' => 'Mahasiswa Biasa',
            'email' => 'mhs@kampus.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);
        $mahasiswa->assignRole('mahasiswa');

        $this->actingAs($mahasiswa)->get(route('admin.portal'))->assertForbidden();

        $bannerImg = UploadedFile::fake()->image('campus.png', 1200, 300);

        Livewire::actingAs($petugas)
            ->test(PortalSettings::class)
            ->set('banner_title', 'Perpustakaan Digital UVERS')
            ->set('banner_subtitle', 'Akses koleksi karya ilmiah sivitas akademika.')
            ->set('search_placeholder', 'Ketik judul atau NIM...')
            ->set('bannerImage', $bannerImg)
            ->call('saveBanner')
            ->assertHasNoErrors();

        Livewire::actingAs($petugas)
            ->test(PortalSettings::class)
            ->set('topMenus', [
                ['label' => 'Beranda', 'url' => '/'],
                ['label' => 'Jenis Koleksi', 'url' => '/#jenis-koleksi'],
                ['label' => 'Panduan', 'url' => '/faq'],
            ])
            ->set('faqItems', [
                ['question' => 'Apakah layanan gratis?', 'answer' => 'Gratis untuk seluruh civitas.'],
            ])
            ->call('saveMenusAndFaq')
            ->assertHasNoErrors();

        Livewire::actingAs($petugas)
            ->test(PortalSettings::class)
            ->set('footer_unit_name', 'UPT Perpustakaan Universitas Universal')
            ->set('footer_address', 'Kompleks Maha Vihara Duta Maitreya')
            ->set('footer_phone', '0778-473399')
            ->set('footer_email', 'lib@uvers.ac.id')
            ->set('footer_npp', '1234567890')
            ->set('footer_copyright', 'Hak Cipta UVERS')
            ->set('footerLinks', [['label' => 'Situs Utama', 'url' => 'https://uvers.ac.id']])
            ->call('saveFooter')
            ->assertHasNoErrors();

        $setting = PortalSetting::query()->firstOrFail();
        $this->assertNotNull($setting->banner_image_path);
        Storage::disk('public')->assertExists($setting->banner_image_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('Perpustakaan Digital UVERS')
            ->assertSee('Ketik judul atau NIM...')
            ->assertSee('logo-uvers-white.png')
            ->assertSee('Panduan')
            ->assertSee('UPT Perpustakaan Universitas Universal')
            ->assertSee('Hak Cipta UVERS')
            ->assertDontSee('Karya Terpublikasi')
            ->assertDontSee('Daftar Fakultas');

        $this->get(route('portal.banner'))->assertOk();
        $this->get(route('public.faq'))->assertOk()->assertSee('Apakah layanan gratis?');
        $this->get(route('public.contact'))->assertOk()->assertSee('Kompleks Maha Vihara Duta Maitreya');
    }

    public function test_homepage_paginates_10_per_page_lazily_and_formats_skripsi_vs_jurnal_metadata(): void
    {
        $student = User::query()->create([
            'nim_nidn' => '21051099',
            'name' => 'Muhammad Dzikra',
            'email' => 'dzikra@student.uvers.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Mahasiswa,
            'is_active' => true,
        ]);

        $lecturer = User::query()->create([
            'nim_nidn' => '00112233',
            'name' => 'Dr. Ratna Sari, M.Kom.',
            'email' => 'ratna@dosen.uvers.ac.id',
            'password' => 'password123',
            'user_type' => UserType::Dosen,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Submission::query()->create([
                'type' => $i === 1 ? SubmissionType::Jurnal : SubmissionType::Skripsi,
                'author_id' => $i === 1 ? $lecturer->id : $student->id,
                'submitted_by_id' => $student->id,
                'title' => "Karya Uji Nomor {$num}",
                'abstract_id' => 'Ringkasan abstrak tersembunyi di beranda.',
                'keywords' => 'uji',
                'year' => 2026,
                'status' => SubmissionStatus::Published,
                'advisors' => $i === 1 ? null : ['Prof. Benyamin Sapiie, Ph.D.', 'Indra Gunawan, Ph.D.'],
                'authors_list' => $i === 1 ? ['Dr. Ratna Sari, M.Kom.'] : null,
                'published_at' => now()->subMinutes(12 - $i),
            ]);
        }

        $page1 = $this->get('/');
        $page1->assertOk()
            ->assertSee('Halaman 1 dari 3')
            ->assertSee('?page=2')
            ->assertSee('?page=3')
            ->assertSee('Penulis: Muhammad Dzikra, Pembimbing: Prof. Benyamin Sapiie, Ph.D.; Indra Gunawan, Ph.D.')
            ->assertDontSee('Ringkasan abstrak tersembunyi di beranda.')
            ->assertDontSee('Karya Uji Nomor 01');

        $page3 = $this->get('/?page=3');
        $page3->assertOk()
            ->assertSee('Halaman 3 dari 3')
            ->assertSee('Karya Uji Nomor 01')
            ->assertSee('Penulis: Dr. Ratna Sari, M.Kom.')
            ->assertDontSee('Pembimbing:');
    }
}
