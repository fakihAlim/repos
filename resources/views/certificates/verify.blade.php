@extends('layouts.public', ['title' => 'Verifikasi Surat Keterangan'])

@section('content')
<div class="max-w-xl mx-auto bg-white border border-slate-200 rounded-lg p-6">
    <h1 class="text-lg font-semibold text-blue-900 mb-4">Verifikasi Keaslian Surat Keterangan</h1>

    @if ($certificate)
        <div class="mb-5 rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Status: DOKUMEN SAH & TERVERIFIKASI
        </div>

        <dl class="space-y-3 text-sm">
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Nomor Surat</dt>
                <dd class="col-span-2 font-medium text-slate-900">{{ $certificate->certificate_number }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Nama Mahasiswa</dt>
                <dd class="col-span-2 font-medium text-slate-900">{{ $certificate->issuedTo?->name }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">NIM</dt>
                <dd class="col-span-2 font-medium text-slate-900">{{ $certificate->issuedTo?->nim_nidn }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Program Studi</dt>
                <dd class="col-span-2 text-slate-900">{{ $certificate->issuedTo?->prodi ?? '-' }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Judul Skripsi</dt>
                <dd class="col-span-2 font-medium text-slate-900">{{ $certificate->submission?->title }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <dt class="text-slate-500">Tanggal Validasi</dt>
                <dd class="col-span-2 text-slate-900">{{ $certificate->issued_at->format('d F Y, H:i') }}</dd>
            </div>
        </dl>
    @else
        <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Data verifikasi untuk kode <span class="font-mono">{{ $searchedUuid }}</span> tidak ditemukan atau tidak sah.
        </div>
    @endif
</div>
@endsection
