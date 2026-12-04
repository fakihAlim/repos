<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PortalSetting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'banner_title',
        'banner_subtitle',
        'banner_image_path',
        'banner_enabled',
        'search_placeholder',
        'top_menus',
        'faq_items',
        'footer_unit_name',
        'footer_address',
        'footer_phone',
        'footer_email',
        'footer_npp',
        'footer_links',
        'footer_copyright',
        'updated_by_id',
    ];

    protected function casts(): array
    {
        return [
            'banner_enabled' => 'boolean',
            'top_menus' => 'array',
            'faq_items' => 'array',
            'footer_links' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['banner_title', 'banner_enabled', 'footer_unit_name'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public static function current(): self
    {
        return Cache::remember('repository:portal:setting', 300, function (): self {
            return self::query()->first() ?? new self(self::defaults());
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('repository:portal:setting');
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'banner_title' => 'Perpustakaan Digital — Universitas Universal',
            'banner_subtitle' => 'Portal arsip digital tugas akhir, skripsi, dan publikasi ilmiah civitas akademika Universitas Universal.',
            'banner_image_path' => 'banners/uvers-campus.webp',
            'banner_enabled' => true,
            'search_placeholder' => 'Cari judul, penulis, NIM, atau kata kunci',
            'top_menus' => [
                ['label' => 'Beranda', 'url' => '/'],
                ['label' => 'Jenis Koleksi', 'url' => '/#jenis-koleksi'],
                ['label' => 'FAQ', 'url' => '/faq'],
                ['label' => 'Kontak', 'url' => '/kontak'],
            ],
            'faq_items' => [
                [
                    'question' => 'Bagaimana cara mengakses berkas skripsi atau jurnal?',
                    'answer' => 'Bagian Cover, Abstrak, dan Bab 1 berstatus Publik dapat dibaca langsung. Bagian lanjutan memerlukan akun login civitas akademika.',
                ],
                [
                    'question' => 'Bagaimana cara mendapatkan Surat Keterangan Unggah Mandiri?',
                    'answer' => 'Setelah seluruh bab divalidasi oleh petugas perpustakaan dan berstatus Dipublikasikan, surat keterangan ber-QR Code dapat diunduh langsung dari Dasbor Mahasiswa.',
                ],
            ],
            'footer_unit_name' => 'UPT Perpustakaan — Universitas Universal',
            'footer_address' => 'Kompleks Maha Vihara Duta Maitreya, Sungai Panas, Kota Batam, Kepulauan Riau',
            'footer_phone' => '(0778) 473399',
            'footer_email' => 'perpustakaan@uvers.ac.id',
            'footer_npp' => '2171062D0000001',
            'footer_links' => [
                ['label' => 'Situs Resmi UVERS', 'url' => 'https://uvers.ac.id'],
                ['label' => 'Perpustakaan Nasional RI', 'url' => 'https://www.perpusnas.go.id'],
                ['label' => 'Indonesia OneSearch', 'url' => 'https://onesearch.id'],
                ['label' => 'OAI-PMH 2.0', 'url' => '/oai-pmh?verb=Identify'],
            ],
            'footer_copyright' => 'Hak Cipta © '.date('Y').' UPT Perpustakaan Universitas Universal.',
        ];
    }
}
