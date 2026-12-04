<div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-md p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-3 border-b border-slate-200">
        <h1 class="text-lg font-bold text-blue-950">
            {{ $submission ? 'Ubah Jurnal Dosen' : 'Unggah Jurnal Dosen' }}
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
                        <label for="targetAuthorId">Pilih Dosen</label>
                        <select id="targetAuthorId" wire:model.live="targetAuthorId">
                            <option value="">-- Pilih Dosen --</option>
                            @foreach ($lecturerOptions as $lecturerOpt)
                                <option value="{{ $lecturerOpt->id }}">{{ $lecturerOpt->nim_nidn }} — {{ $lecturerOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4">
                        <label for="targetNidn">NIDN atau Nama Dosen</label>
                        <input id="targetNidn" type="text" wire:model="targetNidn" placeholder="Cari NIDN atau nama">
                    </div>
                    <div class="md:col-span-3">
                        <button type="button" wire:click="lookupLecturer" class="w-full py-2 px-3 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                            Cari Dosen
                        </button>
                    </div>
                </div>

                @if ($targetAuthorName)
                    <div class="text-xs font-semibold text-blue-950">
                        Terpilih: {{ $targetAuthorName }} ({{ $targetNidn }})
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

                @error('targetNidn')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror

                <div class="flex items-center gap-2 pt-1">
                    <input id="publishImmediately" type="checkbox" wire:model="publishImmediately" class="!w-auto">
                    <label for="publishImmediately" class="!mb-0 font-normal text-sm text-blue-950">Langsung publikasikan setelah disimpan</label>
                </div>
            </div>
        @endif

        <div>
            <label for="title">Judul Artikel Jurnal</label>
            <textarea id="title" rows="2" wire:model="title"></textarea>
            @error('title') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="authors_text">Daftar Penulis</label>
            <input id="authors_text" type="text" wire:model="authors_text">
            @error('authors_text') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="journal_name">Nama Jurnal</label>
                <input id="journal_name" type="text" wire:model="journal_name">
                @error('journal_name') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="volume_issue">Volume / Nomor</label>
                <input id="volume_issue" type="text" wire:model="volume_issue">
                @error('volume_issue') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="year">Tahun</label>
                <input id="year" type="number" wire:model="year">
                @error('year') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="doi_url">Tautan DOI</label>
                <input id="doi_url" type="url" wire:model="doi_url">
                @error('doi_url') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="keywords">Kata Kunci</label>
            <input id="keywords" type="text" wire:model="keywords">
            @error('keywords') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="abstract_id">Abstrak</label>
            <textarea id="abstract_id" rows="4" wire:model="abstract_id"></textarea>
            @error('abstract_id') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-200">
            <div>
                <label for="fileVariant">Jenis Naskah</label>
                <select id="fileVariant" wire:model="fileVariant">
                    <option value="fulltext">Fulltext</option>
                    <option value="preprint">Preprint</option>
                </select>
                @error('fileVariant') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
            <div x-data="{ uploading: false, progress: 0 }" x-on:livewire-upload-start="uploading = true" x-on:livewire-upload-finish="uploading = false; progress = 0" x-on:livewire-upload-error="uploading = false" x-on:livewire-upload-progress="progress = $event.detail.progress">
                <label for="uploadedFile">Unggah File PDF</label>
                <input id="uploadedFile" type="file" accept="application/pdf" wire:model="uploadedFile" class="text-xs">
                <div x-show="uploading" x-cloak class="mt-1.5">
                    <div class="w-full bg-slate-200 rounded h-1.5 overflow-hidden">
                        <div class="bg-blue-700 h-1.5 transition-all" :style="'width: ' + progress + '%'"></div>
                    </div>
                </div>
                @if ($existingFile)
                    <div class="text-xs text-slate-700 mt-1">{{ $existingFile->original_name }} ({{ $existingFile->formattedSize() }})</div>
                @endif
                @error('uploadedFile') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" class="px-4 py-2 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold cursor-pointer">
                Simpan Draft
            </button>
            <button type="submit" wire:loading.attr="disabled" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer">
                <span wire:loading.remove>{{ $isStaff && $publishImmediately ? 'Simpan & Publikasikan' : 'Ajukan Validasi' }}</span>
                <span wire:loading>Memproses...</span>
            </button>
        </div>
    </form>
</div>
