<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('repository.repository_name', 'Repository Kampus') }}</title>
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 text-slate-950 antialiased">
    <!-- Mobile Top Bar -->
    <div class="lg:hidden sticky top-0 z-30 bg-blue-950 text-white border-b border-blue-900 px-4 h-12 flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/logo-uvers-white.png') }}" alt="Logo Universitas Universal" class="h-7 w-auto object-contain">
            <span class="font-bold text-sm tracking-tight text-white">{{ config('repository.repository_name', 'Repository Kampus') }}</span>
        </a>
        <button type="button" id="sidebar-toggle" class="px-3 py-1 rounded bg-blue-800 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
            Menu
        </button>
    </div>

    <!-- Mobile Backdrop -->
    <div id="sidebar-backdrop" class="hidden fixed inset-0 z-30 bg-slate-950/50 lg:hidden"></div>

    <div class="min-h-screen flex">
        <!-- Left Sidebar -->
        <aside id="app-sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-60 shrink-0 bg-blue-950 text-white border-r border-blue-900 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-150 ease-out">
            <div class="flex flex-col min-h-0">
                <div class="px-4 py-3 border-b border-blue-900 shrink-0 flex items-center justify-between gap-2">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/logo-uvers-white.png') }}" alt="Logo Universitas Universal" class="h-8 w-auto object-contain shrink-0">
                        <div class="min-w-0">
                            <div class="font-bold text-sm tracking-tight text-white truncate">
                                {{ config('repository.repository_name', 'Repository Kampus') }}
                            </div>
                            <div class="text-[11px] text-blue-200 truncate">
                                {{ config('repository.campus_name', 'Universitas Universal') }}
                            </div>
                        </div>
                    </a>
                    <button type="button" id="sidebar-close" class="lg:hidden px-2 py-0.5 rounded text-xs font-semibold text-blue-100 hover:bg-blue-900 cursor-pointer">
                        Tutup
                    </button>
                </div>

                <nav class="p-3 space-y-1 text-sm overflow-y-auto">
                    <a href="{{ route('home') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('home') && ! request()->filled('type') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                        Beranda Katalog
                    </a>

                    <div class="pt-2 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-blue-300">
                        Jenis Koleksi
                    </div>
                    <a href="{{ route('home', ['type' => 'skripsi']) }}" class="block px-3 py-1.5 rounded text-xs font-medium {{ request()->routeIs('home') && request()->query('type') === 'skripsi' ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                        Tugas Akhir / Skripsi
                    </a>
                    <a href="{{ route('home', ['type' => 'jurnal']) }}" class="block px-3 py-1.5 rounded text-xs font-medium {{ request()->routeIs('home') && request()->query('type') === 'jurnal' ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                        Jurnal Elektronik Dosen
                    </a>

                    @auth
                        <div class="pt-3 mt-2 border-t border-blue-900">
                            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-300">
                                Ruang Pengguna
                            </div>
                            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                Dasbor Saya
                            </a>

                            @can('createSkripsi', App\Models\Submission::class)
                                <a href="{{ route('submissions.skripsi.create') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('submissions.skripsi.*') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                    Unggah Skripsi
                                </a>
                            @endcan

                            @can('createJurnal', App\Models\Submission::class)
                                <a href="{{ route('submissions.jurnal.create') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('submissions.jurnal.*') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                    Unggah Jurnal
                                </a>
                            @endcan
                        </div>

                        @if(auth()->user()->isStaffOrAdmin())
                            <div class="pt-3 mt-2 border-t border-blue-900">
                                <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-300">
                                    Administrasi
                                </div>
                                <a href="{{ route('staff.queue') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('staff.*') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                    Antrean Validasi
                                </a>
                                <a href="{{ route('admin.portal') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('admin.portal') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                    Kelola Halaman Depan
                                </a>
                                <a href="{{ route('admin.settings') }}" class="block px-3 py-2 rounded font-medium {{ request()->routeIs('admin.settings') ? 'bg-blue-700 text-white font-semibold' : 'text-blue-100 hover:bg-blue-900 hover:text-white' }}">
                                    Pengaturan & Log
                                </a>
                            </div>
                        @endif
                    @endauth
                </nav>
            </div>

            <div class="p-3 border-t border-blue-900 bg-blue-950 shrink-0 space-y-2">
                @auth
                    <div class="px-1">
                        <div class="text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-blue-200 truncate">
                            {{ auth()->user()->nim_nidn ?: auth()->user()->email }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full py-1.5 px-3 rounded bg-blue-800 hover:bg-blue-700 text-white text-xs font-semibold text-center cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block w-full py-2 px-3 rounded bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold text-center">
                        Masuk Akun
                    </a>
                @endauth

                <div class="pt-1 flex items-center justify-between text-[11px] text-blue-300 px-1">
                    <span>UPT Perpustakaan</span>
                    <a href="{{ route('oai-pmh', ['verb' => 'Identify']) }}" class="text-blue-200 hover:text-white underline shrink-0">OAI-PMH</a>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 min-w-0 flex flex-col">
            <main class="flex-1 w-full max-w-6xl mx-auto px-3 sm:px-5 py-4">
                @if (session('status_message'))
                    <div class="mb-4 rounded border border-blue-300 bg-blue-50 px-3.5 py-2.5 text-sm font-medium text-blue-950">
                        {{ session('status_message') }}
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="border-t border-slate-300 bg-white text-xs text-slate-700 py-3 px-4 sm:px-6">
                <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2">
                    <span class="font-medium">{{ config('repository.campus_name') }} — {{ config('repository.repository_name') }}</span>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('oai-pmh', ['verb' => 'Identify']) }}" class="text-blue-800 hover:underline font-medium">OAI-PMH 2.0</a>
                        <a href="{{ route('home') }}" class="text-blue-800 hover:underline font-medium">Katalog</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @livewireScripts
    <script>
        (function () {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const closeBtn = document.getElementById('sidebar-close');

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }

            if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);
        })();
    </script>
    @stack('scripts')
</body>
</html>
