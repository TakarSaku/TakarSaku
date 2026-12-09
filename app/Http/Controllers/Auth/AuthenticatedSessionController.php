<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Regenerasi ID sesi untuk mencegah Session Fixation
        $request->session()->regenerate();

        // Sinkronkan preferensi tema dari DB user ke cookie browser (30 hari)
        $userTheme = $request->user()?->theme_preference ?? 'light';
        Cookie::queue(
            name: 'takarsaku_theme',
            value: in_array($userTheme, ['light', 'dark'], true) ? $userTheme : 'light',
            minutes: 60 * 24 * 30,
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Anda berhasil keluar dari TakarSaku.');
    }
}