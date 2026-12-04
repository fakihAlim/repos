@extends('layouts.public', ['title' => 'Kontak Perpustakaan'])

@section('content')
<div class="max-w-2xl mx-auto bg-white border border-slate-300 rounded-md overflow-hidden">
    <div class="px-5 py-3.5 bg-blue-950 text-white">
        <h1 class="text-base font-bold">Kontak Layanan Repository</h1>
    </div>

    <div class="p-5 space-y-3 text-sm">
        <div class="border-b border-slate-200 pb-2.5">
            <div class="text-xs font-semibold text-slate-600">Unit Pengelola</div>
            <div class="font-bold text-slate-950">{{ $portal->footer_unit_name }}</div>
        </div>
        @if ($portal->footer_address)
            <div class="border-b border-slate-200 pb-2.5">
                <div class="text-xs font-semibold text-slate-600">Alamat</div>
                <div class="text-slate-900">{{ $portal->footer_address }}</div>
            </div>
        @endif
        @if ($portal->footer_phone)
            <div class="border-b border-slate-200 pb-2.5">
                <div class="text-xs font-semibold text-slate-600">Telepon</div>
                <div class="text-slate-900">{{ $portal->footer_phone }}</div>
            </div>
        @endif
        @if ($portal->footer_email)
            <div class="border-b border-slate-200 pb-2.5">
                <div class="text-xs font-semibold text-slate-600">Email</div>
                <div class="text-slate-900">{{ $portal->footer_email }}</div>
            </div>
        @endif
        @if ($portal->footer_npp)
            <div>
                <div class="text-xs font-semibold text-slate-600">Nomor Pokok Perpustakaan (NPP)</div>
                <div class="text-slate-900">{{ $portal->footer_npp }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
