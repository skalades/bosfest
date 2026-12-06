<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        $tournament = Tournament::current();
        $totalMatches = $tournament ? $tournament->matches()->count() : 36;
        $completedMatches = $tournament ? $tournament->matches()->where('is_approved', true)->count() : 0;
        $totalTeams = $tournament ? $tournament->teams()->count() : 36;

        return view('auth.login', [
            'tournament' => $tournament,
            'totalTeams' => $totalTeams ?: 36,
            'totalMatches' => $totalMatches ?: 36,
            'completedMatches' => $completedMatches,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $emailKey = 'login-email:'.Str::transliterate(Str::lower($credentials['email']));
        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($emailKey, 10)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($emailKey));
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($emailKey, 120);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($emailKey);
        $request->session()->regenerate();

        $audit->log('Login ke Panel Panitia', Auth::user());

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, AuditService $audit): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            $audit->log('Logout dari Panel Panitia', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast', 'Anda telah keluar dari panel panitia.');
    }
}
