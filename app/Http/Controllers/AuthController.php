<?php

namespace App\Http\Controllers;

use App\Services\AcademicApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, AcademicApiService $academicApi): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:120'],
        ], [
            'identifier.required' => 'NIM, NIDN, atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = $academicApi->authenticate(
            $credentials['identifier'],
            $credentials['password']
        );

        if (! $user) {
            activity('auth')
                ->withProperties([
                    'identifier' => $credentials['identifier'],
                    'ip' => $request->ip(),
                ])
                ->log('Percobaan login gagal');

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Kredensial tidak valid atau akun tidak aktif.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        activity('auth')
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('Pengguna berhasil login');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            activity('auth')
                ->causedBy($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('Pengguna logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
