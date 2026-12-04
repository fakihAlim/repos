<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('staff.queue') }}" class="text-sm text-blue-700 hover:underline">Kembali ke Antrean</a>
            <h1 class="text-xl font-semibold text-blue-950 mt-1">{{ $submission->title }}</h1>
        </div>
        <span class="text-xs font-medium px-3 py-1 rounded border {{ $submission->status->badgeClasses() }}">
            {{ $submission->status->label() }}
        </span>
    </div>

    <div class="bg-white border border-slate-200 rounded-lg p-5 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        <div>
            <div class="text-slate-500">Penulis</div>
            <div class="font-medium text-slate-900">{{ $submission->author?->name }} ({{ $submission->author?->nim_nidn }})</div>
        </div>
        <div>
            <div class="text-slate-500">Program Studi</div>
            <div class="font-medium text-slate-900">{{ $submission->author?->prodi ?? '-' }}</div>
        </div>
        <div>
            <div class="text-slate-500">Jenis & Tahun</div>
            <div class="font-medium text-slate-900">{{ $submission->type->label() }} · {{ $submission->year }}</div>
        </div>
        @if ($submission->abstract_id)
            <div class="md:col-span-3 pt-2 border-t border-slate-100">
                <div class="text-slate-500 mb-1">Abstrak</div>
                <p class="text-slate-700 leading-relaxed">{{ $submission->abstract_id }}</p>
            </div>
        @endif
    </div>

    @error('status')
        <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
    @enderror

    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-blue-900">Pemeriksaan & Hak Akses Per Bab</h2>
        </div>

        <div class="divide-y divide-slate-200">
            @foreach ($submission->files as $file)
                <div class="p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">{{ $file->section_type->label() }}</div>
                            <div class="text-xs text-slate-500">{{ $file->original_name }} · {{ $file->formattedSize() }}</div>
                        </div>
                        <a href="{{ route('viewer.show', $file->uuid) }}" target="_blank" class="px-3 py-1.5 rounded border border-blue-700 text-blue-700 hover:bg-blue-50 text-xs font-medium">
                            Tinjau Dokumen
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="review_status_{{ $file->id }}">Status Bab</label>
                            <select id="review_status_{{ $file->id }}" wire:model="fileDecisions.{{ $file->id }}.review_status">
                                @foreach ($reviewStatuses as $reviewCase)
                                    <option value="{{ $reviewCase->value }}">{{ $reviewCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="access_level_{{ $file->id }}">Level Akses</label>
                            <select id="access_level_{{ $file->id }}" wire:model="fileDecisions.{{ $file->id }}.access_level">
                                @foreach ($accessLevels as $accessCase)
                                    <option value="{{ $accessCase->value }}">{{ $accessCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="embargo_{{ $file->id }}">Tanggal Embargo</label>
                            <input id="embargo_{{ $file->id }}" type="date" wire:model="fileDecisions.{{ $file->id }}.embargo_until">
                        </div>

                        <div>
                            <label for="note_{{ $file->id }}">Catatan Revisi</label>
                            <input id="note_{{ $file->id }}" type="text" wire:model="fileDecisions.{{ $file->id }}.revision_note">
                            @error("file_{$file->id}")
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <button type="button" wire:click="rejectSubmission" wire:confirm="Yakin ingin menolak pengajuan ini?" class="px-4 py-2 rounded border border-red-300 bg-white hover:bg-red-50 text-red-700 text-sm font-medium cursor-pointer">
                Tolak Pengajuan
            </button>

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" wire:click="requestRevision" class="px-4 py-2 rounded border border-amber-400 bg-amber-50 hover:bg-amber-100 text-amber-900 text-sm font-medium cursor-pointer">
                    Kembalikan untuk Revisi
                </button>
                <button type="button" wire:click="approveAndPublish" wire:confirm="Setujui dan publikasikan karya ilmiah ini?" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium cursor-pointer">
                    Setujui & Publikasikan
                </button>
            </div>
        </div>
    </div>
</div>
