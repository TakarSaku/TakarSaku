<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $cookieTheme = (string) $request->cookie('takarsaku_theme', 'light');
        $initialTheme = in_array($cookieTheme, ['light', 'dark'], true) ? $cookieTheme : 'light';

        // Password otomatis di-hash oleh cast 'password' => 'hashed' pada Model User
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'theme_preference' => $initialTheme,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        Cookie::queue(
            name: 'takarsaku_theme',
            value: $initialTheme,
            minutes: 60 * 24 * 30,
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        );

        return redirect()->route('dashboard')
            ->with('status', 'Akun berhasil dibuat. Selamat datang di TakarSaku!');
    }
}