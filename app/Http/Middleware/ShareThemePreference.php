<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareThemePreference
{
    public function handle(Request $request, Closure $next): Response
    {
        $theme = $request->user()?->theme_preference
            ?? (string) $request->cookie('takarsaku_theme', 'light');

        if (! in_array($theme, ['light', 'dark'], true)) {
            $theme = 'light';
        }

        View::share('currentTheme', $theme);

        return $next($request);
    }
}