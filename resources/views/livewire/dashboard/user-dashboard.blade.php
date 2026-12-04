<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-blue-950">Dasbor Pengguna</h1>
            <p class="text-xs sm:text-sm font-medium text-slate-700">
                {{ $user->name }} · {{ $user->nim_nidn ?? $user->email }}
                @if ($user->prodi)
                    · {{ $user->prodi }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('createSkripsi', App\Models\Submission::class)
                <a href="{{ route('submissions.skripsi.create') }}" class="px-3.5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs sm:text-sm font-semibold">
                    Unggah Skripsi
                </a>
            @endcan
            @can('createJurnal', App\Models\Submission::class)
                <a href="{{ route('submissions.jurnal.create') }}" class="px-3.5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs sm:text-sm font-semibold">
                    Unggah Jurnal
                </a>
            @endcan
            @if ($user->isStaffOrAdmin())
                <a href="{{ route('staff.queue') }}" class="px-3.5 py-2 rounded border border-blue-700 text-blue-800 hover:bg-blue-50 text-xs sm:text-sm font-semibold">
                    Antrean Validasi
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-300 rounded-md p-3">
            <div class="text-xs font-semibold text-slate-600">Total Karya</div>
            <div class="text-xl font-bold text-slate-950 mt-0.5">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white border border-slate-300 rounded-md p-3">
            <div class="text-xs font-semibold text-slate-600">Menunggu Validasi</div>
            <div class="text-xl font-bold text-blue-800 mt-0.5">{{ $stats['submitted'] }}</div>
        </div>
        <div class="bg-white border border-slate-300 rounded-md p-3">
            <div class="text-xs font-semibold text-slate-600">Perlu Revisi</div>
            <div class="text-xl font-bold text-amber-800 mt-0.5">{{ $stats['revision'] }}</div>
        </div>
        <div class="bg-white border border-slate-300 rounded-md p-3">
            <div class="text-xs font-semibold text-slate-600">Dipublikasikan</div>
            <div class="text-xl font-bold text-emerald-800 mt-0.5">{{ $stats['published'] }}</div>
        </div>
    </div>

    <div class="bg-white border border-slate-300 rounded-md overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-blue-950">Daftar Karya Ilmiah</h2>
            <div class="w-44">
                <select wire:model.live="statusFilter" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    @foreach (\App\Enums\SubmissionStatus::cases() as $statusCase)
                        <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-100 text-slate-800 border-b border-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 font-bold">Judul</th>
                        <th class="px-4 py-2.5 font-bold">Jenis</th>
                        <th class="px-4 py-2.5 font-bold">Penulis</th>
                        <th class="px-4 py-2.5 font-bold">Status</th>
                        <th class="px-4 py-2.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($submissions as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('works.show', $item->uuid) }}" class="font-semibold text-blue-950 hover:underline">
                                    {{ $item->title }}
                                </a>
                                <div class="text-xs text-slate-600 mt-0.5">Tahun {{ $item->year }} · {{ $item->files->count() }} berkas</div>
                            </td>
                            <td class="px-4 py-2.5 text-slate-800 whitespace-nowrap">{{ $item->type->label() }}</td>
                            <td class="px-4 py-2.5 text-slate-800">{{ $item->author?->name }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded border {{ $item->status->badgeClasses() }}">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                                @can('update', $item)
                                    @if ($item->type === \App\Enums\SubmissionType::Skripsi)
                                        <a href="{{ route('submissions.skripsi.edit', $item->uuid) }}" class="text-blue-800 hover:underline font-semibold text-xs">
                                            {{ $item->status === \App\Enums\SubmissionStatus::RevisionRequired ? 'Revisi' : 'Ubah' }}
                                        </a>
                                    @else
                                        <a href="{{ route('submissions.jurnal.edit', $item->uuid) }}" class="text-blue-800 hover:underline font-semibold text-xs">
                                            {{ $item->status === \App\Enums\SubmissionStatus::RevisionRequired ? 'Revisi' : 'Ubah' }}
                                        </a>
                                    @endif
                                @endcan

                                @if ($item->status === \App\Enums\SubmissionStatus::Draft)
                                    <button type="button" wire:click="deleteDraft('{{ $item->uuid }}')" wire:confirm="Hapus draft karya ilmiah ini?" class="text-red-700 hover:underline font-semibold text-xs cursor-pointer">
                                        Hapus
                                    </button>
                                @endif

                                @if ($item->certificate)
                                    @can('download', $item->certificate)
                                        <a href="{{ route('certificates.download', $item->certificate->uuid) }}" class="px-2.5 py-1 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">
                                            Unduh Surat
                                        </a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-600">
                                Belum ada karya ilmiah tercatat.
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
