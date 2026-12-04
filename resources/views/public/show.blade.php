@extends('layouts.public', ['title' => $submission->title])

@push('meta')
    <meta name="citation_title" content="{{ $submission->title }}">
    @foreach ($submission->authorNamesForCitation() as $citationAuthor)
        <meta name="citation_author" content="{{ $citationAuthor }}">
    @endforeach
    <meta name="citation_publication_date" content="{{ $submission->year }}">
    @if ($submission->journal_name)
        <meta name="citation_journal_title" content="{{ $submission->journal_name }}">
    @endif
    @if ($publicPdfUrl)
        <meta name="citation_pdf_url" content="{{ $publicPdfUrl }}">
    @endif
@endpush

@section('content')
<div class="mb-3">
    <a href="{{ route('home') }}" class="text-xs sm:text-sm font-semibold text-blue-800 hover:underline">Kembali ke Katalog</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
    <section class="lg:col-span-2 bg-white border border-slate-300 rounded-md p-4 sm:p-5 space-y-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-100 text-blue-950 border border-blue-300">
                    {{ $submission->type->label() }}
                </span>
                <span class="text-xs font-semibold text-slate-700">Tahun {{ $submission->year }}</span>
            </div>
            <h1 class="text-lg sm:text-xl font-bold text-slate-950 leading-snug">{{ $submission->title }}</h1>
        </div>

        <table class="w-full text-xs sm:text-sm border-y border-slate-300">
            <tbody class="divide-y divide-slate-200">
                <tr>
                    <th class="py-2 pr-3 text-left font-semibold text-slate-700 w-40 align-top">Penulis</th>
                    <td class="py-2 font-semibold text-slate-950">{{ implode(', ', $submission->authorNamesForCitation()) }}</td>
                </tr>
                @if ($submission->author?->nim_nidn)
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">NIM / NIDN</th>
                        <td class="py-2 text-slate-900">{{ $submission->author->nim_nidn }}</td>
                    </tr>
                @endif
                @if ($submission->author?->prodi)
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">Program Studi</th>
                        <td class="py-2 text-slate-900">
                            {{ $submission->author->prodi }}{{ $submission->author->fakultas ? ' — '.$submission->author->fakultas : '' }}
                        </td>
                    </tr>
                @endif
                @if (! empty($submission->advisors))
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">Pembimbing</th>
                        <td class="py-2 text-slate-900">{{ implode('; ', $submission->advisors) }}</td>
                    </tr>
                @endif
                @if ($submission->journal_name)
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">Jurnal</th>
                        <td class="py-2 text-slate-900">
                            {{ $submission->journal_name }}{{ $submission->volume_issue ? ' ('.$submission->volume_issue.')' : '' }}
                        </td>
                    </tr>
                @endif
                @if ($submission->doi_url)
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">DOI</th>
                        <td class="py-2">
                            <a href="{{ $submission->doi_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-800 hover:underline break-all">
                                {{ $submission->doi_url }}
                            </a>
                        </td>
                    </tr>
                @endif
                @if (! empty($submission->keywordList()))
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">Kata Kunci</th>
                        <td class="py-2 text-slate-900">{{ implode(', ', $submission->keywordList()) }}</td>
                    </tr>
                @endif
                @if ($submission->published_at)
                    <tr>
                        <th class="py-2 pr-3 text-left font-semibold text-slate-700 align-top">Tanggal Input</th>
                        <td class="py-2 text-slate-900">{{ $submission->published_at->format('d F Y') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        @if ($submission->abstract_id)
            <div>
                <h2 class="text-sm font-bold text-blue-950 mb-1">Abstrak (Indonesia)</h2>
                <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $submission->abstract_id }}</p>
            </div>
        @endif

        @if ($submission->abstract_en)
            <div>
                <h2 class="text-sm font-bold text-blue-950 mb-1">Abstract (English)</h2>
                <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $submission->abstract_en }}</p>
            </div>
        @endif

        @php
            $apaAuthors = implode(', ', $submission->authorNamesForCitation());
            $apaText = "{$apaAuthors} ({$submission->year}). {$submission->title}. ".($submission->journal_name ? "{$submission->journal_name}. " : config('repository.campus_name').'. ').route('works.show', $submission->uuid);
            $bibtexKey = \Illuminate\Support\Str::slug($submission->author?->name ?? 'author', '').$submission->year;
            $bibtexText = "@misc{{$bibtexKey},\n  author = {{$apaAuthors}},\n  title = {{$submission->title}},\n  year = {{$submission->year}},\n  url = {".route('works.show', $submission->uuid)."}\n}";
        @endphp

        <div class="pt-3 border-t border-slate-200 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-blue-950">Sitasi Karya</h2>
                <div class="flex items-center gap-2">
                    <button type="button" data-copy-target="cite-apa" class="copy-cite-btn px-2.5 py-1 rounded border border-slate-300 bg-white hover:border-blue-600 text-xs font-semibold text-slate-900 cursor-pointer">
                        Salin APA
                    </button>
                    <button type="button" data-copy-target="cite-bibtex" class="copy-cite-btn px-2.5 py-1 rounded border border-slate-300 bg-white hover:border-blue-600 text-xs font-semibold text-slate-900 cursor-pointer">
                        Salin BibTeX
                    </button>
                </div>
            </div>
            <p id="cite-apa" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded p-2.5 leading-relaxed">{{ $apaText }}</p>
            <pre id="cite-bibtex" class="hidden">{{ $bibtexText }}</pre>
        </div>
    </section>

    <aside class="bg-white border border-slate-300 rounded-md overflow-hidden h-fit">
        <div class="px-4 py-2.5 bg-blue-950 text-white text-xs font-bold uppercase tracking-wide">
            Berkas Dokumen
        </div>

        <div class="p-4 divide-y divide-slate-200">
            @forelse ($submission->files as $file)
                <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-950 truncate">{{ $file->section_type->label() }}</div>
                        <div class="text-xs font-medium text-slate-600">
                            {{ $file->access_level->label() }} · {{ $file->formattedSize() }}
                            @if ($file->embargo_until && $file->access_level !== \App\Enums\AccessLevel::Public)
                                · Embargo {{ $file->embargo_until->format('d/m/Y') }}
                            @endif
                        </div>
                    </div>

                    @can('viewContent', $file)
                        <a href="{{ route('viewer.show', $file->uuid) }}" class="shrink-0 px-3 py-1.5 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">
                            Baca
                        </a>
                    @else
                        @if ($file->access_level === \App\Enums\AccessLevel::Authenticated && auth()->guest())
                            <a href="{{ route('login') }}" class="shrink-0 px-3 py-1.5 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold">
                                Masuk
                            </a>
                        @else
                            <span class="shrink-0 text-xs font-semibold text-slate-500">Terbatas</span>
                        @endif
                    @endcan
                </div>
            @empty
                <p class="text-sm text-slate-600">Belum ada berkas tersedia.</p>
            @endforelse
        </div>
    </aside>
</div>

@if (isset($relatedWorks) && $relatedWorks->isNotEmpty())
    <section class="mt-4 bg-white border border-slate-300 rounded-md overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-300 text-sm font-bold text-blue-950">
            Karya Terkait
        </div>
        <div class="divide-y divide-slate-200">
            @foreach ($relatedWorks as $related)
                <div class="px-4 py-3 hover:bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('works.show', $related->uuid) }}" class="text-sm font-semibold text-blue-950 hover:underline">
                            {{ $related->title }}
                        </a>
                        <div class="text-xs text-slate-700 mt-0.5">
                            {{ implode(', ', $related->authorNamesForCitation()) }} · {{ $related->type->label() }} · {{ $related->year }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.copy-cite-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(btn.dataset.copyTarget);
            if (!target || !navigator.clipboard) return;
            navigator.clipboard.writeText(target.textContent.trim()).then(function () {
                const orig = btn.textContent;
                btn.textContent = 'Tersalin';
                setTimeout(function () { btn.textContent = orig; }, 1500);
            });
        });
    });
})();
</script>
@endpush
