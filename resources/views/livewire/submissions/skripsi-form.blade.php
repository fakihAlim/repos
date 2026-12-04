<div class="max-w-4xl mx-auto bg-white border border-slate-300 rounded-md p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-3 border-b border-slate-200">
        <h1 class="text-lg font-bold text-blue-950">
            {{ $submission ? ($isRevisionMode ? 'Revisi Skripsi' : 'Ubah Pengajuan Skripsi') : 'Unggah Skripsi Baru' }}
        </h1>
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-blue-800 hover:underline">Kembali</a>
    </div>

    @if ($errors->has('files') || $errors->has('status'))
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800">
            {{ $errors->first('files') ?: $errors->first('status') }}
        </div>
    @endif

    <form wire:submit.prevent="submitWork" class="space-y-4">
        @if ($isStaff)
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4 space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-5">
                        <label for="targetAuthorId">Pilih Mahasiswa</label>
                        <select id="targetAuthorId" wire:model.live="targetAuthorId">
                            <option value="">-- Pilih Mahasiswa --</option>
                            @foreach ($studentOptions as $studentOpt)
                                <option value="{{ $studentOpt->id }}">{{ $studentOpt->nim_nidn }} — {{ $studentOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4">
                        <label for="targetNim">NIM atau Nama Mahasiswa</label>
                        <input id="targetNim" type="text" wire:model="targetNim" placeholder="Cari NIM atau nama">
                    </div>
                    <div class="md:col-span-3">
                        <button type="button" wire:click="lookupStudent" class="w-full py-2 px-3 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                            Cari Mahasiswa
                        </button>
                    </div>
                </div>

                @if ($targetAuthorName)
                    <div class="text-xs font-semibold text-blue-950">
                        Terpilih: {{ $targetAuthorName }} ({{ $targetNim }})
                    </div>
                @endif

                @if (! empty($searchCandidates))
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach ($searchCandidates as $cand)
                            <button type="button" wire:click="selectCandidate({{ $cand['id'] }})" class="px-2.5 py-1 rounded border border-blue-400 bg-white hover:bg-blue-100 text-xs font-semibold text-blue-950 cursor-pointer">
                                {{ $cand['nim_nidn'] }} — {{ $cand['name'] }} ({{ $cand['prodi'] }})
                            </button>
                        @endforeach
                    </div>
                @endif

                @error('targetNim')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror

                <div class="flex items-center gap-2 pt-1">
                    <input id="publishImmediately" type="checkbox" wire:model="publishImmediately" class="!w-auto">
                    <label for="publishImmediately" class="!mb-0 font-normal text-sm text-blue-950">Langsung publikasikan setelah disimpan</label>
                </div>
            </div>
        @endif

        <div>
            <label for="title">Judul Skripsi</label>
            <textarea id="title" rows="2" wire:model="title" @disabled($isRevisionMode)></textarea>
            @error('title') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="abstract_id">Abstrak (Indonesia)</label>
                <textarea id="abstract_id" rows="4" wire:model="abstract_id" @disabled($isRevisionMode)></textarea>
                @error('abstract_id') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="abstract_en">Abstrak (Inggris)</label>
                <textarea id="abstract_en" rows="4" wire:model="abstract_en" @disabled($isRevisionMode)></textarea>
                @error('abstract_en') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="keywords">Kata Kunci</label>
                <input id="keywords" type="text" wire:model="keywords" @disabled($isRevisionMode)>
                @error('keywords') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="year">Tahun</label>
                <input id="year" type="number" wire:model="year" @disabled($isRevisionMode)>
                @error('year') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="advisor_1">Pembimbing 1</label>
                <input id="advisor_1" type="text" wire:model="advisor_1" @disabled($isRevisionMode)>
                @error('advisor_1') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="advisor_2">Pembimbing 2</label>
                <input id="advisor_2" type="text" wire:model="advisor_2" @disabled($isRevisionMode)>
                @error('advisor_2') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="pt-3 border-t border-slate-200">
            <h2 class="text-sm font-bold text-blue-950 mb-3">Unggah Dokumen Per Bab (PDF)</h2>
            @error('uploads') <p class="mb-2 text-xs font-medium text-red-700">{{ $message }}</p> @enderror

            <div class="divide-y divide-slate-200 border border-slate-300 rounded-md">
                @foreach ($sections as $section)
                    @php
                        $existing = $existingFiles->get($section->value);
                        $locked = $isRevisionMode && $existing && $existing->review_status === \App\Enums\ReviewStatus::Approved;
                        $needsRevision = $existing && $existing->review_status === \App\Enums\ReviewStatus::RevisionRequired;
                    @endphp
                    <div class="p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3 {{ $needsRevision ? 'bg-amber-50' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-950">{{ $section->label() }}</span>
                                @if ($existing)
                                    <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-300">
                                        {{ $existing->review_status->label() }}
                                    </span>
                                @endif
                            </div>

                            @if ($existing)
                                <div class="text-xs text-slate-700 mt-1 truncate">
                                    {{ $existing->original_name }} ({{ $existing->formattedSize() }})
                                </div>
                            @endif

                            @if ($needsRevision && $existing->revision_note)
                                <div class="mt-1.5 text-xs text-amber-900 font-semibold">
                                    Catatan Revisi: {{ $existing->revision_note }}
                                </div>
                            @endif

                            @error("uploads.{$section->value}")
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="w-full md:w-72 shrink-0" x-data="{ uploading: false, progress: 0 }" x-on:livewire-upload-start="uploading = true" x-on:livewire-upload-finish="uploading = false; progress = 0" x-on:livewire-upload-error="uploading = false" x-on:livewire-upload-progress="progress = $event.detail.progress">
                            @if ($locked)
                                <span class="text-xs font-semibold text-emerald-700">Bab telah disetujui</span>
                            @else
                                <input type="file" accept="application/pdf" wire:model="uploads.{{ $section->value }}" class="text-xs">
                                <div x-show="uploading" x-cloak class="mt-1.5">
                                    <div class="w-full bg-slate-200 rounded h-1.5 overflow-hidden">
                                        <div class="bg-blue-700 h-1.5 transition-all" :style="'width: ' + progress + '%'"></div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
            @if (! $isRevisionMode)
                <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" class="px-4 py-2 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold cursor-pointer">
                    Simpan Draft
                </button>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                <span wire:loading.remove>{{ $isStaff && $publishImmediately ? 'Simpan & Publikasikan' : 'Ajukan Validasi' }}</span>
                <span wire:loading>Memproses...</span>
            </button>
        </div>
    </form>
</div>
