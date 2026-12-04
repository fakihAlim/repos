@extends('layouts.public', ['title' => 'FAQ Repository'])

@section('content')
<div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-md overflow-hidden">
    <div class="px-5 py-3.5 bg-blue-950 text-white">
        <h1 class="text-base font-bold">Pertanyaan yang Sering Diajukan (FAQ)</h1>
    </div>

    <div class="divide-y divide-slate-200">
        @forelse ($portal->faq_items ?? [] as $faq)
            @if (! empty($faq['question']))
                <div class="p-4 sm:p-5">
                    <h2 class="text-sm font-bold text-blue-950 mb-1.5">{{ $faq['question'] }}</h2>
                    <p class="text-sm text-slate-800 leading-relaxed">{{ $faq['answer'] ?? '' }}</p>
                </div>
            @endif
        @empty
            <div class="p-6 text-sm text-slate-600 text-center">Belum ada daftar FAQ.</div>
        @endforelse
    </div>
</div>
@endsection
