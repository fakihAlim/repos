<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-lg font-bold text-blue-950">Kelola Halaman Depan Portal</h1>
        <a href="{{ route('home') }}" target="_blank" class="px-3 py-1.5 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold">
            Lihat Halaman Depan
        </a>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="$set('activeTab', 'banner')" class="px-3.5 py-1.5 rounded text-xs sm:text-sm font-semibold cursor-pointer {{ $activeTab === 'banner' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-300 text-slate-800 hover:border-blue-600' }}">
            Banner & Pencarian
        </button>
        <button type="button" wire:click="$set('activeTab', 'menus')" class="px-3.5 py-1.5 rounded text-xs sm:text-sm font-semibold cursor-pointer {{ $activeTab === 'menus' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-300 text-slate-800 hover:border-blue-600' }}">
            Menu Atas & FAQ
        </button>
        <button type="button" wire:click="$set('activeTab', 'footer')" class="px-3.5 py-1.5 rounded text-xs sm:text-sm font-semibold cursor-pointer {{ $activeTab === 'footer' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-300 text-slate-800 hover:border-blue-600' }}">
            Footer
        </button>
    </div>

    @if ($activeTab === 'banner')
        <div class="bg-white border border-slate-300 rounded-md p-5 max-w-2xl">
            <h2 class="text-sm font-bold text-blue-950 mb-4 pb-2 border-b border-slate-200">Pengaturan Banner & Pencarian</h2>

            <form wire:submit.prevent="saveBanner" class="space-y-4">
                <div>
                    <label for="banner_title">Judul Banner</label>
                    <input id="banner_title" type="text" wire:model="banner_title">
                    @error('banner_title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="banner_subtitle">Subjudul Banner</label>
                    <textarea id="banner_subtitle" rows="2" wire:model="banner_subtitle"></textarea>
                    @error('banner_subtitle') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="search_placeholder">Teks Placeholder Pencarian</label>
                    <input id="search_placeholder" type="text" wire:model="search_placeholder">
                    @error('search_placeholder') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="bannerImage">Gambar Latar Banner</label>
                    <input id="bannerImage" type="file" accept="image/png,image/jpeg,image/webp" wire:model="bannerImage" class="text-xs">
                    @error('bannerImage') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                    @if ($existing_banner_path)
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ route('portal.banner') }}" alt="Banner aktif" class="h-14 w-28 object-cover rounded border border-slate-300">
                            <button type="button" wire:click="removeBannerImage" class="px-2.5 py-1 rounded border border-red-300 text-red-700 hover:bg-red-50 text-xs font-semibold cursor-pointer">
                                Hapus Gambar
                            </button>
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <input id="banner_enabled" type="checkbox" wire:model="banner_enabled" class="!w-auto">
                    <label for="banner_enabled" class="!mb-0 font-normal text-sm text-slate-900">Tampilkan banner di halaman depan</label>
                </div>

                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Banner
                </button>
            </form>
        </div>
    @elseif ($activeTab === 'faculties')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <div class="bg-white border border-slate-300 rounded-md p-4">
                <h2 class="text-sm font-bold text-blue-950 mb-3 pb-2 border-b border-slate-200">
                    {{ $editingFacultyId ? 'Ubah Fakultas' : 'Tambah Fakultas' }}
                </h2>

                <form wire:submit.prevent="saveFaculty" class="space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="faculty_code">Kode</label>
                            <input id="faculty_code" type="text" wire:model="faculty_code">
                            @error('faculty_code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="faculty_sort_order">Urutan</label>
                            <input id="faculty_sort_order" type="number" wire:model="faculty_sort_order">
                            @error('faculty_sort_order') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="faculty_name">Nama Fakultas</label>
                        <input id="faculty_name" type="text" wire:model="faculty_name">
                        @error('faculty_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="faculty_description">Daftar Program Studi / Ringkasan</label>
                        <textarea id="faculty_description" rows="3" wire:model="faculty_description"></textarea>
                        @error('faculty_description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="faculty_is_active" type="checkbox" wire:model="faculty_is_active" class="!w-auto">
                        <label for="faculty_is_active" class="!mb-0 font-normal text-sm text-slate-900">Aktif di halaman depan</label>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" class="px-4 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold cursor-pointer">
                            {{ $editingFacultyId ? 'Simpan Perubahan' : 'Tambah Fakultas' }}
                        </button>
                        @if ($editingFacultyId)
                            <button type="button" wire:click="cancelEditFaculty" class="px-3 py-2 rounded border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                                Batal
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white border border-slate-300 rounded-md overflow-hidden">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-300">
                    <h2 class="text-sm font-bold text-blue-950">Daftar Fakultas Terdaftar</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-100 text-slate-800 border-b border-slate-300 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-2.5 font-bold">Kode</th>
                                <th class="px-4 py-2.5 font-bold">Fakultas</th>
                                <th class="px-4 py-2.5 font-bold">Status</th>
                                <th class="px-4 py-2.5 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($faculties as $faculty)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-blue-950 whitespace-nowrap">{{ $faculty->code }}</td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-semibold text-slate-950">{{ $faculty->name }}</div>
                                        @if ($faculty->description)
                                            <div class="text-xs text-slate-600">{{ $faculty->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-xs font-semibold whitespace-nowrap">
                                        {{ $faculty->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-2">
                                        <button type="button" wire:click="editFaculty({{ $faculty->id }})" class="text-xs font-semibold text-blue-800 hover:underline cursor-pointer">
                                            Ubah
                                        </button>
                                        <button type="button" wire:click="deleteFaculty({{ $faculty->id }})" class="text-xs font-semibold text-red-700 hover:underline cursor-pointer">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-600">Belum ada fakultas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif ($activeTab === 'menus')
        <div class="bg-white border border-slate-300 rounded-md p-5 max-w-3xl">
            <form wire:submit.prevent="saveMenusAndFaq" class="space-y-6">
                <div>
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200">
                        <h2 class="text-sm font-bold text-blue-950">Menu Navigasi Bagian Atas</h2>
                        <button type="button" wire:click="addTopMenu" class="px-3 py-1 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold cursor-pointer">
                            Tambah Menu
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($topMenus as $idx => $menu)
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                <div class="sm:col-span-5">
                                    <label for="menu_label_{{ $idx }}">Label Menu</label>
                                    <input id="menu_label_{{ $idx }}" type="text" wire:model="topMenus.{{ $idx }}.label">
                                    @error("topMenus.{$idx}.label") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-5">
                                    <label for="menu_url_{{ $idx }}">URL Tujuan</label>
                                    <input id="menu_url_{{ $idx }}" type="text" wire:model="topMenus.{{ $idx }}.url">
                                    @error("topMenus.{$idx}.url") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="button" wire:click="removeTopMenu({{ $idx }})" class="w-full py-2 px-2 rounded border border-red-300 text-red-700 hover:bg-red-50 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200">
                        <h2 class="text-sm font-bold text-blue-950">Daftar Pertanyaan (FAQ)</h2>
                        <button type="button" wire:click="addFaqItem" class="px-3 py-1 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold cursor-pointer">
                            Tambah FAQ
                        </button>
                    </div>

                    <div class="space-y-3">
                        @foreach ($faqItems as $idx => $faq)
                            <div class="p-3 border border-slate-200 rounded bg-slate-50 space-y-2">
                                <div>
                                    <label for="faq_q_{{ $idx }}">Pertanyaan</label>
                                    <input id="faq_q_{{ $idx }}" type="text" wire:model="faqItems.{{ $idx }}.question">
                                    @error("faqItems.{$idx}.question") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="faq_a_{{ $idx }}">Jawaban</label>
                                    <textarea id="faq_a_{{ $idx }}" rows="2" wire:model="faqItems.{{ $idx }}.answer"></textarea>
                                    @error("faqItems.{$idx}.answer") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="text-right">
                                    <button type="button" wire:click="removeFaqItem({{ $idx }})" class="text-xs font-semibold text-red-700 hover:underline cursor-pointer">
                                        Hapus Pertanyaan
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Menu & FAQ
                </button>
            </form>
        </div>
    @else
        <div class="bg-white border border-slate-300 rounded-md p-5 max-w-3xl">
            <h2 class="text-sm font-bold text-blue-950 mb-4 pb-2 border-b border-slate-200">Pengaturan Footer Halaman Depan</h2>

            <form wire:submit.prevent="saveFooter" class="space-y-4">
                <div>
                    <label for="footer_unit_name">Nama Unit / Lembaga</label>
                    <input id="footer_unit_name" type="text" wire:model="footer_unit_name">
                    @error('footer_unit_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="footer_address">Alamat</label>
                    <textarea id="footer_address" rows="2" wire:model="footer_address"></textarea>
                    @error('footer_address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="footer_phone">Telepon</label>
                        <input id="footer_phone" type="text" wire:model="footer_phone">
                        @error('footer_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="footer_email">Email</label>
                        <input id="footer_email" type="email" wire:model="footer_email">
                        @error('footer_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="footer_npp">Nomor Pokok Perpustakaan (NPP)</label>
                        <input id="footer_npp" type="text" wire:model="footer_npp">
                        @error('footer_npp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="footer_copyright">Teks Hak Cipta</label>
                    <input id="footer_copyright" type="text" wire:model="footer_copyright">
                    @error('footer_copyright') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-bold text-blue-950">Tautan Terkait di Footer</h3>
                        <button type="button" wire:click="addFooterLink" class="px-3 py-1 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold cursor-pointer">
                            Tambah Tautan
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($footerLinks as $idx => $link)
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                <div class="sm:col-span-5">
                                    <label for="flink_label_{{ $idx }}">Label Tautan</label>
                                    <input id="flink_label_{{ $idx }}" type="text" wire:model="footerLinks.{{ $idx }}.label">
                                    @error("footerLinks.{$idx}.label") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-5">
                                    <label for="flink_url_{{ $idx }}">URL</label>
                                    <input id="flink_url_{{ $idx }}" type="text" wire:model="footerLinks.{{ $idx }}.url">
                                    @error("footerLinks.{$idx}.url") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="button" wire:click="removeFooterLink({{ $idx }})" class="w-full py-2 px-2 rounded border border-red-300 text-red-700 hover:bg-red-50 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Footer
                </button>
            </form>
        </div>
    @endif
</div>
