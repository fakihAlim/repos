@php
    $portalData = $portal ?? \App\Models\PortalSetting::current();
    $topMenus = $portalData->top_menus ?: \App\Models\PortalSetting::defaults()['top_menus'];
    $footerLinks = $portalData->footer_links ?: \App\Models\PortalSetting::defaults()['footer_links'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('repository.repository_name', 'Repository Kampus') }}</title>
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-slate-100 text-slate-950 antialiased">
    <!-- Top Navigation Bar (Digilib Style) -->
    <header class="bg-blue-950 text-white border-b border-blue-900 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="h-14 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                    <img src="{{ asset('images/logo-uvers-white.png') }}" alt="Logo Universitas Universal" class="h-9 w-auto object-contain">
                    <span class="font-bold text-sm sm:text-base tracking-tight text-white">
                        {{ config('repository.repository_name', 'Repository Kampus') }}
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-1 text-sm">
                    @foreach ($topMenus as $menu)
                        @if (! empty($menu['label']) && ! empty($menu['url']))
                            @php($isExternal = str_starts_with($menu['url'], 'http'))
                            <a href="{{ $menu['url'] }}" @if($isExternal) target="_blank" rel="noopener noreferrer" @endif class="px-3 py-1.5 rounded font-medium text-blue-100 hover:bg-blue-900 hover:text-white">
                                {{ $menu['label'] }}
                            </a>
                        @endif
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold">
                            Dasbor
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded bg-blue-900 hover:bg-blue-800 text-blue-100 text-xs font-semibold cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold">
                            Masuk
                        </a>
                    @endauth

                    <button type="button" id="public-menu-toggle" class="md:hidden px-3 py-1.5 rounded bg-blue-900 hover:bg-blue-800 text-white text-xs font-semibold cursor-pointer">
                        Menu
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Menu -->
            <div id="public-mobile-menu" class="hidden md:hidden pb-3 pt-1 border-t border-blue-900 space-y-1 text-sm">
                @foreach ($topMenus as $menu)
                    @if (! empty($menu['label']) && ! empty($menu['url']))
                        @php($isExternal = str_starts_with($menu['url'], 'http'))
                        <a href="{{ $menu['url'] }}" @if($isExternal) target="_blank" rel="noopener noreferrer" @endif class="block px-3 py-2 rounded font-medium text-blue-100 hover:bg-blue-900 hover:text-white">
                            {{ $menu['label'] }}
                        </a>
                    @endif
                @endforeach
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2 rounded font-medium text-blue-100 hover:bg-blue-900 cursor-pointer">
                            Keluar ({{ auth()->user()->name }})
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-5">
        @if (session('status_message'))
            <div class="mb-4 rounded border border-blue-300 bg-blue-50 px-3.5 py-2.5 text-sm font-medium text-blue-950">
                {{ session('status_message') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Institutional Footer (Digilib Style) -->
    <footer class="bg-blue-950 text-blue-100 border-t-4 border-blue-700 mt-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
            <div class="space-y-1.5">
                <div class="text-sm font-bold text-white">{{ $portalData->footer_unit_name }}</div>
                @if ($portalData->footer_address)
                    <p class="text-blue-200 leading-relaxed">{{ $portalData->footer_address }}</p>
                @endif
                @if ($portalData->footer_phone)
                    <div class="text-blue-200">Telepon: {{ $portalData->footer_phone }}</div>
                @endif
                @if ($portalData->footer_email)
                    <div class="text-blue-200">Email: {{ $portalData->footer_email }}</div>
                @endif
                @if ($portalData->footer_npp)
                    <div class="text-blue-200">NPP: {{ $portalData->footer_npp }}</div>
                @endif
            </div>

            <div>
                <div class="text-sm font-bold text-white mb-2">Tautan Terkait</div>
                <ul class="space-y-1.5">
                    @foreach ($footerLinks as $link)
                        @if (! empty($link['label']) && ! empty($link['url']))
                            @php($isExternal = str_starts_with($link['url'], 'http'))
                            <li>
                                <a href="{{ $link['url'] }}" @if($isExternal) target="_blank" rel="noopener noreferrer" @endif class="text-blue-200 hover:text-white hover:underline">
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>

            <div>
                <div class="text-sm font-bold text-white mb-2">Akses Koleksi</div>
                <ul class="space-y-1.5">
                    <li><a href="{{ route('home', ['type' => 'skripsi']) }}" class="text-blue-200 hover:text-white hover:underline">Tugas Akhir / Skripsi</a></li>
                    <li><a href="{{ route('home', ['type' => 'jurnal']) }}" class="text-blue-200 hover:text-white hover:underline">Jurnal Elektronik Dosen</a></li>
                    <li><a href="{{ route('public.faq') }}" class="text-blue-200 hover:text-white hover:underline">FAQ Repository</a></li>
                    <li><a href="{{ route('public.contact') }}" class="text-blue-200 hover:text-white hover:underline">Kontak Perpustakaan</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-blue-900 bg-blue-950/90 py-3 px-4 sm:px-6 text-xs text-blue-200">
            <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2">
                <span>{{ $portalData->footer_copyright ?: '© '.date('Y').' '.config('repository.campus_name') }}</span>
                <a href="{{ route('oai-pmh', ['verb' => 'Identify']) }}" class="text-blue-200 hover:text-white underline">OAI-PMH 2.0</a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('public-menu-toggle');
            const menu = document.getElementById('public-mobile-menu');
            if (btn && menu) {
                btn.addEventListener('click', function () {
                    menu.classList.toggle('hidden');
                });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
