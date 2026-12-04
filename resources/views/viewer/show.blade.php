@extends('layouts.public', ['title' => $documentFile->section_type->label().' — '.$submission->title])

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
<div class="mb-3 flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-300 rounded-md px-4 py-3">
    <div class="min-w-0">
        <a href="{{ route('works.show', $submission->uuid) }}" class="text-xs font-semibold text-blue-800 hover:underline">
            Kembali ke Detail Karya
        </a>
        <h1 class="text-sm sm:text-base font-bold text-blue-950 mt-0.5 truncate">
            {{ $documentFile->section_type->label() }} — {{ $submission->title }}
        </h1>
    </div>

    <div class="text-xs font-semibold text-slate-700 shrink-0">
        Total <span id="page-total">{{ $totalPages }}</span> halaman
    </div>
</div>

<div id="viewer-container" class="secure-viewer-surface bg-slate-200 border border-slate-300 rounded-md p-3 sm:p-5 space-y-4">
    <div id="pages-stack" class="flex flex-col items-center gap-4"></div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const surface = document.getElementById('viewer-container');
    const pagesStack = document.getElementById('pages-stack');
    const totalEl = document.getElementById('page-total');

    const signEndpoint = @json($signEndpoint);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let totalPages = {{ (int) $totalPages }};
    const preSignedUrls = @json($signedPageUrls);

    const loadedPages = new Set();
    const queuedPages = [];
    const queuedSet = new Set();
    let activeWorkers = 0;
    const maxConcurrency = 2;

    function blockEvent(e) {
        e.preventDefault();
        return false;
    }

    surface.addEventListener('contextmenu', blockEvent);
    surface.addEventListener('dragstart', blockEvent);
    surface.addEventListener('selectstart', blockEvent);

    document.addEventListener('keydown', function (e) {
        const key = (e.key || '').toLowerCase();
        if ((e.ctrlKey || e.metaKey) && ['p', 's', 'u', 'c'].includes(key)) {
            e.preventDefault();
        }
    });

    async function getSignedUrl(page, forceRefresh) {
        if (!forceRefresh && preSignedUrls[page]) {
            const url = preSignedUrls[page];
            delete preSignedUrls[page];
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
        if (data.total_pages && data.total_pages > totalPages) {
            syncPageSlots(data.total_pages);
        }
        return data.url;
    }

    async function renderPage(page) {
        const wrapper = pagesStack.querySelector('[data-page="' + page + '"]');
        if (!wrapper || loadedPages.has(page)) {
            return;
        }

        const canvas = wrapper.querySelector('canvas');
        const statusEl = wrapper.querySelector('.page-status');
        statusEl.textContent = 'Memuat halaman ' + page + '...';
        statusEl.classList.remove('hidden');

        try {
            let signedUrl = await getSignedUrl(page, false);
            let imgRes = await fetch(signedUrl, { credentials: 'same-origin' });

            if (imgRes.status === 403) {
                signedUrl = await getSignedUrl(page, true);
                imgRes = await fetch(signedUrl, { credentials: 'same-origin' });
            }

            if (!imgRes.ok) {
                throw new Error('Halaman ' + page + ' gagal dimuat');
            }

            const headerTotal = parseInt(imgRes.headers.get('X-Total-Pages') || '0', 10);
            if (headerTotal > totalPages) {
                syncPageSlots(headerTotal);
            }

            const blob = await imgRes.blob();
            const bitmap = await createImageBitmap(blob);

            canvas.width = bitmap.width;
            canvas.height = bitmap.height;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(bitmap, 0, 0);
            bitmap.close();

            loadedPages.add(page);
            statusEl.classList.add('hidden');
        } catch (err) {
            statusEl.textContent = err.message || 'Gagal menampilkan halaman.';
        }
    }

    function pumpQueue() {
        while (activeWorkers < maxConcurrency && queuedPages.length > 0) {
            const page = queuedPages.shift();
            queuedSet.delete(page);
            activeWorkers++;
            renderPage(page).finally(function () {
                activeWorkers--;
                pumpQueue();
            });
        }
    }

    function enqueuePage(page) {
        if (loadedPages.has(page) || queuedSet.has(page)) {
            return;
        }
        queuedSet.add(page);
        queuedPages.push(page);
        queuedPages.sort(function (a, b) { return a - b; });
        pumpQueue();
    }

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            const page = parseInt(entry.target.dataset.page, 10);
            enqueuePage(page);
            observer.unobserve(entry.target);
        });
    }, {
        root: null,
        rootMargin: '350px 0px',
        threshold: 0.01
    });

    function createPageSlot(page) {
        const wrapper = document.createElement('div');
        wrapper.dataset.page = String(page);
        wrapper.className = 'w-full max-w-4xl bg-white border border-slate-300 shadow-sm flex flex-col items-center justify-center min-h-[240px]';

        const statusEl = document.createElement('div');
        statusEl.className = 'page-status text-xs font-medium text-slate-600 py-4';
        statusEl.textContent = 'Menyiapkan halaman ' + page + '...';

        const canvas = document.createElement('canvas');
        canvas.className = 'max-w-full block';
        canvas.addEventListener('contextmenu', blockEvent);

        wrapper.appendChild(statusEl);
        wrapper.appendChild(canvas);
        pagesStack.appendChild(wrapper);
        observer.observe(wrapper);
    }

    function syncPageSlots(newTotal) {
        const existingCount = pagesStack.children.length;
        totalPages = newTotal;
        totalEl.textContent = totalPages;
        for (let p = existingCount + 1; p <= totalPages; p++) {
            createPageSlot(p);
        }
    }

    syncPageSlots(totalPages);
})();
</script>
@endpush
