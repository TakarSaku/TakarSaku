<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class ThemePreferenceController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'in:light,dark'],
        ]);

        $theme = $validated['theme'];

        if ($request->user() !== null) {
            $request->user()->update([
                'theme_preference' => $theme,
            ]);
        }

        Cookie::queue(
            name: 'takarsaku_theme',
            value: $theme,
            minutes: 60 * 24 * 30,
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        );

        if ($request->expectsJson()) {
            return response()->json(['theme' => $theme]);
        }

        return back();
    }
}