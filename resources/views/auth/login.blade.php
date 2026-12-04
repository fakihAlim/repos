@extends('layouts.public', ['title' => 'Masuk'])

@section('content')
<div class="max-w-md mx-auto mt-6 bg-white border border-slate-300 rounded-md p-6">
    <div class="mb-5 pb-4 border-b border-slate-200 flex items-center gap-3">
        <img src="{{ asset('images/logo-uvers-blue.png') }}" alt="Logo Universitas Universal" class="h-10 w-auto object-contain">
        <h1 class="text-base font-bold text-blue-950">Masuk ke Repository Kampus</h1>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="identifier">NIM / NIDN / Email</label>
            <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus>
            @error('identifier')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password">Kata Sandi</label>
            <input id="password" name="password" type="password" required>
            @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2">
            <input id="remember" name="remember" type="checkbox" class="!w-auto rounded border-slate-300 text-blue-700">
            <label for="remember" class="!mb-0 font-normal text-sm text-slate-700">Ingat sesi saya</label>
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium cursor-pointer">
            Masuk
        </button>
    </form>
</div>
@endsection
