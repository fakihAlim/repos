<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-lg font-bold text-blue-950">Antrean Validasi Perpustakaan</h1>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('submissions.skripsi.create') }}" class="px-3 py-1.5 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">
                Input Skripsi Atas Nama
            </a>
            <a href="{{ route('submissions.jurnal.create') }}" class="px-3 py-1.5 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs font-semibold">
                Input Jurnal Atas Nama
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-300 rounded-md p-3.5 grid grid-cols-1 md:grid-cols-3 gap-2.5">
        <div class="md:col-span-2">
            <label for="queue-search">Pencarian</label>
            <input id="queue-search" type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul, nama penulis, atau NIM">
        </div>
        <div>
            <label for="queue-status">Status</label>
            <select id="queue-status" wire:model.live="status">
                <option value="">Semua Status</option>
                @foreach (\App\Enums\SubmissionStatus::cases() as $statusCase)
                    <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white border border-slate-300 rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-100 text-slate-800 border-b border-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 font-bold">Karya Ilmiah</th>
                        <th class="px-4 py-2.5 font-bold">Penulis</th>
                        <th class="px-4 py-2.5 font-bold">Jenis</th>
                        <th class="px-4 py-2.5 font-bold">Status</th>
                        <th class="px-4 py-2.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($submissions as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-950">{{ $item->title }}</div>
                                <div class="text-xs text-slate-600 mt-0.5">Tahun {{ $item->year }} · {{ $item->files->count() }} berkas</div>
                            </td>
                            <td class="px-4 py-2.5 text-slate-800">
                                <div class="font-medium">{{ $item->author?->name }}</div>
                                <div class="text-xs text-slate-600">{{ $item->author?->nim_nidn }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-slate-800 whitespace-nowrap">{{ $item->type->label() }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded border {{ $item->status->badgeClasses() }}">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <a href="{{ route('staff.review', $item->uuid) }}" class="px-3 py-1.5 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-600">
                                Tidak ada data naskah pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($submissions->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-200">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>
</div>
