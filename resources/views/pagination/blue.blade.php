@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="text-slate-700 font-semibold">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
        </div>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="px-2.5 py-1.5 rounded border border-slate-200 bg-slate-100 text-slate-400 font-semibold">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white hover:border-blue-600 text-slate-900 font-semibold">
                    Sebelumnya
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 py-1.5 text-slate-500 font-semibold">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="px-3 py-1.5 rounded border border-blue-700 bg-blue-700 text-white font-bold">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white hover:border-blue-600 text-slate-900 font-semibold">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-2.5 py-1.5 rounded border border-blue-700 bg-blue-700 hover:bg-blue-800 text-white font-semibold">
                    Selanjutnya
                </a>
            @else
                <span class="px-2.5 py-1.5 rounded border border-slate-200 bg-slate-100 text-slate-400 font-semibold">
                    Selanjutnya
                </span>
            @endif
        </div>
    </nav>
@endif
