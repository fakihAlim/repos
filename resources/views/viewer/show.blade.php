@extends('layouts.app', ['title' => $documentFile->section_type->label().' — '.$submission->title])

@push('styles')
<style>
    @media print {
        html, body {
            display: none !important;
        }
    }

    .secure-viewer-surface {
        -webkit-user-select: none;
        user-select: none;
        -webkit-touch-callout: none;
    }
</style>
@endpush

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('works.show', $submission->uuid) }}" class="text-sm text-blue-700 hover:underline">
            Kembali ke Detail Karya
        </a>
        <h1 class="text-base font-semibold text-blue-950 mt-1">
            {{ $documentFile->section_type->label() }} — {{ $submission->title }}
        </h1>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" id="btn-prev" class="px-3 py-1.5 rounded border border-slate-300 bg-white hover:bg-slate-50 text-sm text-slate-700 cursor-pointer disabled:opacity-40">
            Sebelumnya
        </button>
        <span class="text-sm text-slate-700 px-2">
            Halaman <span id="page-current">1</span> / <span id="page-total">{{ $totalPages }}</span>
        </span>
        <button type="button" id="btn-next" class="px-3 py-1.5 rounded border border-slate-300 bg-white hover:bg-slate-50 text-sm text-slate-700 cursor-pointer disabled:opacity-40">
            Berikutnya
        </button>
    </div>
</div>

<div id="viewer-container" class="secure-viewer-surface bg-slate-200 border border-slate-300 rounded-lg p-4 flex flex-col items-center justify-center min-h-[70vh]">
    <div id="viewer-status" class="text-sm text-slate-600 mb-2">Memuat halaman...</div>
    <canvas id="document-canvas" class="max-w-full bg-white shadow-sm"></canvas>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const canvas = document.getElementById('document-canvas');
    const ctx = canvas.getContext('2d');
    const statusEl = document.getElementById('viewer-status');
    const currentEl = document.getElementById('page-current');
    const totalEl = document.getElementById('page-total');
    const btnPrev = document.getElementById('btn-prev');
    const btnNext = document.getElementById('btn-next');
    const surface = document.getElementById('viewer-container');

    const signEndpoint = @json($signEndpoint);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let currentPage = 1;
    let totalPages = {{ (int) $totalPages }};
    let initialUrl = @json($initialPageUrl);

    function blockEvent(e) {
        e.preventDefault();
        return false;
    }

    surface.addEventListener('contextmenu', blockEvent);
    surface.addEventListener('dragstart', blockEvent);
    surface.addEventListener('selectstart', blockEvent);
    canvas.addEventListener('contextmenu', blockEvent);

    document.addEventListener('keydown', function (e) {
        const key = (e.key || '').toLowerCase();
        if ((e.ctrlKey || e.metaKey) && ['p', 's', 'u', 'c'].includes(key)) {
            e.preventDefault();
        }
    });

    async function fetchSignedUrl(page) {
        if (page === 1 && initialUrl) {
            const url = initialUrl;
            initialUrl = null;
            return url;
        }

        const res = await fetch(signEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ page })
        });

        if (!res.ok) {
            throw new Error('Gagal memperoleh token halaman');
        }

        const data = await res.json();
        totalPages = data.total_pages || totalPages;
        totalEl.textContent = totalPages;
        return data.url;
    }

    async function loadPage(page) {
        statusEl.textContent = 'Memuat halaman ' + page + '...';
        statusEl.classList.remove('hidden');
        btnPrev.disabled = true;
        btnNext.disabled = true;

        try {
            const signedUrl = await fetchSignedUrl(page);
            const imgRes = await fetch(signedUrl, { credentials: 'same-origin' });
            if (!imgRes.ok) {
                throw new Error('Dokumen gagal dimuat');
            }

            const blob = await imgRes.blob();
            const bitmap = await createImageBitmap(blob);

            canvas.width = bitmap.width;
            canvas.height = bitmap.height;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(bitmap, 0, 0);
            bitmap.close();

            currentPage = page;
            currentEl.textContent = currentPage;
            statusEl.classList.add('hidden');
        } catch (err) {
            statusEl.textContent = err.message || 'Gagal menampilkan halaman dokumen.';
        } finally {
            btnPrev.disabled = currentPage <= 1;
            btnNext.disabled = currentPage >= totalPages;
        }
    }

    btnPrev.addEventListener('click', function () {
        if (currentPage > 1) {
            loadPage(currentPage - 1);
        }
    });

    btnNext.addEventListener('click', function () {
        if (currentPage < totalPages) {
            loadPage(currentPage + 1);
        }
    });

    loadPage(1);
})();
</script>
@endpush
