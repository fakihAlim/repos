<?php

namespace App\Livewire\Admin;

use App\Models\Faculty;
use App\Models\PortalSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Kelola Halaman Depan')]
class PortalSettings extends Component
{
    use WithFileUploads;

    public string $activeTab = 'banner';

    // Banner & Search
    public string $banner_title = '';

    public string $banner_subtitle = '';

    public bool $banner_enabled = true;

    public string $search_placeholder = '';

    public ?string $existing_banner_path = null;

    public mixed $bannerImage = null;

    // Top Menus & FAQ
    /** @var list<array{label: string, url: string}> */
    public array $topMenus = [];

    /** @var list<array{question: string, answer: string}> */
    public array $faqItems = [];

    // Footer
    public string $footer_unit_name = '';

    public string $footer_address = '';

    public string $footer_phone = '';

    public string $footer_email = '';

    public string $footer_npp = '';

    public string $footer_copyright = '';

    /** @var list<array{label: string, url: string}> */
    public array $footerLinks = [];

    // Faculty CRUD
    public ?int $editingFacultyId = null;

    public string $faculty_code = '';

    public string $faculty_name = '';

    public string $faculty_description = '';

    public int $faculty_sort_order = 0;

    public bool $faculty_is_active = true;

    public function mount(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $setting = PortalSetting::query()->first() ?? new PortalSetting(PortalSetting::defaults());

        $this->banner_title = (string) $setting->banner_title;
        $this->banner_subtitle = (string) ($setting->banner_subtitle ?? '');
        $this->banner_enabled = (bool) $setting->banner_enabled;
        $this->search_placeholder = (string) ($setting->search_placeholder ?? '');
        $this->existing_banner_path = $setting->banner_image_path;

        $defaults = PortalSetting::defaults();
        $this->topMenus = $setting->top_menus ?: $defaults['top_menus'];
        $this->faqItems = $setting->faq_items ?: $defaults['faq_items'];

        $this->footer_unit_name = (string) ($setting->footer_unit_name ?? '');
        $this->footer_address = (string) ($setting->footer_address ?? '');
        $this->footer_phone = (string) ($setting->footer_phone ?? '');
        $this->footer_email = (string) ($setting->footer_email ?? '');
        $this->footer_npp = (string) ($setting->footer_npp ?? '');
        $this->footer_copyright = (string) ($setting->footer_copyright ?? '');
        $this->footerLinks = $setting->footer_links ?: $defaults['footer_links'];
    }

    public function saveBanner(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $this->validate([
            'banner_title' => ['required', 'string', 'max:200'],
            'banner_subtitle' => ['nullable', 'string', 'max:600'],
            'banner_enabled' => ['boolean'],
            'search_placeholder' => ['required', 'string', 'max:200'],
            'bannerImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $setting = $this->getOrCreateSetting();

        $bannerPath = $setting->banner_image_path;
        if ($this->bannerImage) {
            if ($bannerPath && Storage::disk('public')->exists($bannerPath)) {
                Storage::disk('public')->delete($bannerPath);
            }

            $bannerPath = $this->reencodeAndStoreBanner($this->bannerImage->getRealPath());
            $this->bannerImage = null;
        }

        $setting->update([
            'banner_title' => trim($this->banner_title),
            'banner_subtitle' => trim($this->banner_subtitle) ?: null,
            'banner_enabled' => $this->banner_enabled,
            'search_placeholder' => trim($this->search_placeholder),
            'banner_image_path' => $bannerPath,
            'updated_by_id' => Auth::id(),
        ]);

        $this->existing_banner_path = $bannerPath;
        PortalSetting::clearCache();

        session()->flash('status_message', 'Banner dan kolom pencarian berhasil diperbarui.');
    }

    public function removeBannerImage(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $setting = $this->getOrCreateSetting();
        if ($setting->banner_image_path && Storage::disk('public')->exists($setting->banner_image_path)) {
            Storage::disk('public')->delete($setting->banner_image_path);
        }

        $setting->update([
            'banner_image_path' => null,
            'updated_by_id' => Auth::id(),
        ]);

        $this->existing_banner_path = null;
        PortalSetting::clearCache();

        session()->flash('status_message', 'Gambar banner dihapus.');
    }

    public function addTopMenu(): void
    {
        $this->topMenus[] = ['label' => '', 'url' => '/'];
    }

    public function removeTopMenu(int $index): void
    {
        unset($this->topMenus[$index]);
        $this->topMenus = array_values($this->topMenus);
    }

    public function addFaqItem(): void
    {
        $this->faqItems[] = ['question' => '', 'answer' => ''];
    }

    public function removeFaqItem(int $index): void
    {
        unset($this->faqItems[$index]);
        $this->faqItems = array_values($this->faqItems);
    }

    public function saveMenusAndFaq(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $safeUrlRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $this->isSafeNavUrl((string) $value)) {
                $fail('URL hanya boleh berupa path internal (diawali /) atau alamat http/https yang sah.');
            }
        };

        $this->validate([
            'topMenus.*.label' => ['required', 'string', 'max:60'],
            'topMenus.*.url' => ['required', 'string', 'max:255', $safeUrlRule],
            'faqItems.*.question' => ['required', 'string', 'max:255'],
            'faqItems.*.answer' => ['required', 'string', 'max:1000'],
        ]);

        $cleanMenus = array_values(array_map(fn (array $m) => [
            'label' => trim($m['label']),
            'url' => trim($m['url']),
        ], $this->topMenus));

        $cleanFaq = array_values(array_map(fn (array $f) => [
            'question' => trim($f['question']),
            'answer' => trim($f['answer']),
        ], $this->faqItems));

        $setting = $this->getOrCreateSetting();
        $setting->update([
            'top_menus' => $cleanMenus,
            'faq_items' => $cleanFaq,
            'updated_by_id' => Auth::id(),
        ]);

        PortalSetting::clearCache();
        session()->flash('status_message', 'Menu atas dan daftar FAQ berhasil diperbarui.');
    }

    public function addFooterLink(): void
    {
        $this->footerLinks[] = ['label' => '', 'url' => 'https://'];
    }

    public function removeFooterLink(int $index): void
    {
        unset($this->footerLinks[$index]);
        $this->footerLinks = array_values($this->footerLinks);
    }

    public function saveFooter(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $safeUrlRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $this->isSafeNavUrl((string) $value)) {
                $fail('URL tautan hanya boleh berupa path internal (diawali /) atau alamat http/https yang sah.');
            }
        };

        $this->validate([
            'footer_unit_name' => ['required', 'string', 'max:200'],
            'footer_address' => ['nullable', 'string', 'max:500'],
            'footer_phone' => ['nullable', 'string', 'max:80'],
            'footer_email' => ['nullable', 'email', 'max:120'],
            'footer_npp' => ['nullable', 'string', 'max:80'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
            'footerLinks.*.label' => ['required', 'string', 'max:100'],
            'footerLinks.*.url' => ['required', 'string', 'max:255', $safeUrlRule],
        ]);

        $cleanLinks = array_values(array_map(fn (array $l) => [
            'label' => trim($l['label']),
            'url' => trim($l['url']),
        ], $this->footerLinks));

        $setting = $this->getOrCreateSetting();
        $setting->update([
            'footer_unit_name' => trim($this->footer_unit_name),
            'footer_address' => trim($this->footer_address) ?: null,
            'footer_phone' => trim($this->footer_phone) ?: null,
            'footer_email' => trim($this->footer_email) ?: null,
            'footer_npp' => trim($this->footer_npp) ?: null,
            'footer_copyright' => trim($this->footer_copyright) ?: null,
            'footer_links' => $cleanLinks,
            'updated_by_id' => Auth::id(),
        ]);

        PortalSetting::clearCache();
        session()->flash('status_message', 'Informasi footer berhasil diperbarui.');
    }

    public function saveFaculty(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);

        $this->validate([
            'faculty_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('faculties', 'code')->ignore($this->editingFacultyId),
            ],
            'faculty_name' => ['required', 'string', 'max:160'],
            'faculty_description' => ['nullable', 'string', 'max:500'],
            'faculty_sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'faculty_is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => strtoupper(trim($this->faculty_code)),
            'name' => trim($this->faculty_name),
            'description' => trim($this->faculty_description) ?: null,
            'sort_order' => $this->faculty_sort_order,
            'is_active' => $this->faculty_is_active,
        ];

        if ($this->editingFacultyId) {
            Faculty::query()->findOrFail($this->editingFacultyId)->update($payload);
            session()->flash('status_message', 'Data fakultas diperbarui.');
        } else {
            Faculty::query()->create($payload);
            session()->flash('status_message', 'Fakultas baru ditambahkan.');
        }

        Faculty::clearCache();
        $this->cancelEditFaculty();
    }

    public function editFaculty(int $id): void
    {
        $faculty = Faculty::query()->findOrFail($id);
        $this->editingFacultyId = $faculty->id;
        $this->faculty_code = $faculty->code;
        $this->faculty_name = $faculty->name;
        $this->faculty_description = (string) ($faculty->description ?? '');
        $this->faculty_sort_order = $faculty->sort_order;
        $this->faculty_is_active = $faculty->is_active;
        $this->activeTab = 'faculties';
    }

    public function cancelEditFaculty(): void
    {
        $this->editingFacultyId = null;
        $this->faculty_code = '';
        $this->faculty_name = '';
        $this->faculty_description = '';
        $this->faculty_sort_order = 0;
        $this->faculty_is_active = true;
    }

    public function deleteFaculty(int $id): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);
        Faculty::query()->findOrFail($id)->delete();
        Faculty::clearCache();
        session()->flash('status_message', 'Fakultas dihapus.');
    }

    private function isSafeNavUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private function reencodeAndStoreBanner(?string $realPath): string
    {
        $bytes = $realPath && is_readable($realPath) ? file_get_contents($realPath) : false;
        $img = $bytes !== false ? @imagecreatefromstring($bytes) : false;

        if (! $img) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bannerImage' => 'Gambar banner tidak valid atau gagal diproses.',
            ]);
        }

        try {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);

            ob_start();
            imagewebp($img, null, 85);
            $webpBytes = (string) ob_get_clean();

            $path = 'banners/'.Str::uuid().'.webp';
            Storage::disk('public')->put($path, $webpBytes);

            return $path;
        } finally {
            imagedestroy($img);
        }
    }

    private function getOrCreateSetting(): PortalSetting
    {
        return PortalSetting::query()->first()
            ?? PortalSetting::query()->create(PortalSetting::defaults());
    }

    public function render()
    {
        return view('livewire.admin.portal-settings', [
            'faculties' => Faculty::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
