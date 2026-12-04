@extends('layouts.public', ['title' => 'Beranda Katalog'])

@section('content')
<!-- Banner Utama Kampus (Dikelola Admin) -->
@if ($portal->banner_enabled)
    <section class="relative overflow-hidden rounded-md border border-blue-950 bg-blue-950 text-white mb-4 min-h-[190px] sm:min-h-[240px] flex items-end">
        @if ($portal->banner_image_path)
            <img src="{{ route('portal.banner') }}" alt="{{ $portal->banner_title }}" class="absolute inset-0 w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-r from-blue-950/90 via-blue-950/70 to-blue-950/35"></div>
        @endif
        <div class="relative w-full p-5 sm:p-7">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                {{ $portal->banner_title }}
            </h1>
            @if ($portal->banner_subtitle)
                <p class="mt-1.5 text-sm text-blue-100 max-w-3xl leading-relaxed">
                    {{ $portal->banner_subtitle }}
                </p>
            @endif
        </div>
    </section>
@endif

<!-- Kolom Pencarian & Filter -->
<section class="bg-white border border-slate-300 rounded-md p-4 mb-4">
    <form method="GET" action="{{ route('home') }}" class="space-y-2.5">
        <div class="flex flex-col sm:flex-row gap-2">
            <input id="q" name="q" type="text" value="{{ $search }}" placeholder="{{ $portal->search_placeholder ?: 'Cari judul, penulis, NIM, atau kata kunci' }}" class="flex-1">
            <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer shrink-0">
                Cari Koleksi
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
            <div>
                <select name="type" aria-label="Jenis Koleksi" class="!text-xs !py-1.5">
                    <option value="">Semua Jenis Koleksi</option>
                    <option value="skripsi" @selected($selectedType === 'skripsi')>Tugas Akhir / Skripsi</option>
                    <option value="jurnal" @selected($selectedType === 'jurnal')>Jurnal Elektronik Dosen</option>
                </select>
            </div>
            <div>
                <select name="prodi" aria-label="Program Studi" class="!text-xs !py-1.5">
                    <option value="">Semua Program Studi</option>
                    @foreach ($prodis as $prod)
                        <option value="{{ $prod }}" @selected($selectedProdi === $prod)>{{ $prod }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="year" aria-label="Tahun Terbit" class="!text-xs !py-1.5">
                    <option value="">Semua Tahun</option>
                    @foreach ($years as $yearOption)
                        <option value="{{ $yearOption }}" @selected((int) $selectedYear === (int) $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="sort" aria-label="Urutkan" class="!text-xs !py-1.5">
                    <option value="latest" @selected(($selectedSort ?? 'latest') === 'latest')>Urutkan: Terbaru</option>
                    <option value="year_desc" @selected(($selectedSort ?? '') === 'year_desc')>Tahun Terbaru</option>
                    <option value="year_asc" @selected(($selectedSort ?? '') === 'year_asc')>Tahun Terlama</option>
                    <option value="title_asc" @selected(($selectedSort ?? '') === 'title_asc')>Judul A–Z</option>
                </select>
            </div>
        </div>
    </form>
</section>

<!-- Daftar Koleksi & Faset -->
<div id="jenis-koleksi" class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-start">
    <section class="lg:col-span-3 bg-white border border-slate-300 rounded-md overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-300 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-blue-950">
                Koleksi Karya Ilmiah
            </h2>
            <div class="flex items-center gap-3 text-xs">
                <span class="font-semibold text-slate-700">Halaman {{ $submissions->currentPage() }}</span>
                @if ($search !== '' || $selectedType !== '' || $selectedYear !== null || $selectedProdi !== '' || ($selectedSort ?? 'latest') !== 'latest')
                    <a href="{{ route('home') }}" class="font-semibold text-blue-800 hover:underline">Reset Filter</a>
                @endif
            </div>
        </div>

        <div class="divide-y divide-slate-200">
            @forelse ($submissions as $item)
                <article class="p-4 hover:bg-slate-50 transition-colors">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                        <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded bg-blue-100 text-blue-950 border border-blue-300">
                            {{ $item->type->label() }} · {{ $item->year }}
                        </span>
                        @if ($item->author?->prodi)
                            <span class="text-xs font-medium text-slate-700">
                                {{ $item->author->prodi }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-sm sm:text-base font-bold text-blue-700 uppercase leading-snug mb-1">
                        <a href="{{ route('works.show', $item->uuid) }}" class="hover:underline">
                            {{ $item->title }}
                        </a>
                    </h3>

                    <div class="text-xs text-slate-700 leading-relaxed">
                        {{ ($item->published_at ?? $item->created_at)->format('d M Y') }},
                        Penulis: {{ implode(', ', $item->authorNamesForCitation()) }}@if($item->type === \App\Enums\SubmissionType::Skripsi && ! empty($item->advisors)), Pembimbing: {{ implode('; ', $item->advisors) }}@endif
                    </div>
                </article>
            @empty
                <div class="p-6 text-center text-sm font-medium text-slate-700">
                    Belum ada karya ilmiah yang sesuai dengan filter.
                </div>
            @endforelse
        </div>

        @if ($submissions->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $submissions->onEachSide(1)->links('pagination.blue') }}
            </div>
        @endif
    </section>

    <aside class="lg:col-span-1 space-y-3">
        <div class="bg-white border border-slate-300 rounded-md overflow-hidden">
            <div class="px-3.5 py-2.5 bg-blue-950 text-white text-xs font-bold uppercase tracking-wide">
                Jenis Koleksi
            </div>
            <div class="divide-y divide-slate-200 text-xs">
                <a href="{{ route('home') }}" class="px-3.5 py-2 flex items-center justify-between hover:bg-blue-50 {{ $selectedType === '' ? 'font-bold text-blue-900 bg-blue-50' : 'text-slate-800' }}">
                    <span>Semua Koleksi</span>
                    <span class="font-semibold text-slate-700">{{ $totalPublished }}</span>
                </a>
                <a href="{{ route('home', ['type' => 'skripsi']) }}" class="px-3.5 py-2 flex items-center justify-between hover:bg-blue-50 {{ $selectedType === 'skripsi' ? 'font-bold text-blue-900 bg-blue-50' : 'text-slate-800' }}">
                    <span>Tugas Akhir / Skripsi</span>
                    <span class="font-semibold text-slate-700">{{ (int) ($typeCounts['skripsi'] ?? 0) }}</span>
                </a>
                <a href="{{ route('home', ['type' => 'jurnal']) }}" class="px-3.5 py-2 flex items-center justify-between hover:bg-blue-50 {{ $selectedType === 'jurnal' ? 'font-bold text-blue-900 bg-blue-50' : 'text-slate-800' }}">
                    <span>Jurnal Elektronik Dosen</span>
                    <span class="font-semibold text-slate-700">{{ (int) ($typeCounts['jurnal'] ?? 0) }}</span>
                </a>
            </div>
        </div>

        @if ($years->isNotEmpty())
            <div class="bg-white border border-slate-300 rounded-md overflow-hidden">
                <div class="px-3.5 py-2.5 bg-blue-950 text-white text-xs font-bold uppercase tracking-wide">
                    Tahun Terbit
                </div>
                <div class="p-3 flex flex-wrap gap-1.5">
                    @foreach ($years as $yearOption)
                        <a href="{{ route('home', ['year' => $yearOption]) }}" class="px-2.5 py-1 rounded border text-xs font-semibold {{ (int) $selectedYear === (int) $yearOption ? 'bg-blue-700 text-white border-blue-700' : 'bg-slate-50 text-slate-800 border-slate-300 hover:border-blue-600' }}">
                            {{ $yearOption }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
