<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\PendapatanBulanan;
use App\Models\PosUangSaku;
use App\Models\TransaksiPos;
use App\Policies\PendapatanBulananPolicy;
use App\Policies\PosUangSakuPolicy;
use App\Policies\TransaksiPosPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa skema HTTPS pada seluruh asset(), route(), dan form action di produksi (Railway)
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Registrasi eksplisit Policy anti-IDOR untuk Pos, Transaksi, & Pendapatan Bulanan
        Gate::policy(PosUangSaku::class, PosUangSakuPolicy::class);
        Gate::policy(TransaksiPos::class, TransaksiPosPolicy::class);
        Gate::policy(PendapatanBulanan::class, PendapatanBulananPolicy::class);

        // Sediakan variabel $currentTheme ke seluruh Blade view (auth maupun guest)
        View::composer('*', function (BladeView $view): void {
            if (array_key_exists('currentTheme', $view->getData())) {
                return;
            }

            $user = auth()->user();
            $candidate = $user?->theme_preference
                ?? request()->cookie('takarsaku_theme')
                ?? request()->cookie('theme')
                ?? session('theme')
                ?? 'light';

            $theme = in_array($candidate, ['light', 'dark'], true) ? $candidate : 'light';

            $view->with('currentTheme', $theme);
        });
    }
}