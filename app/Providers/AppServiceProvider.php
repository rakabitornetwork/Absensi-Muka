<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(
            ['layouts.*', 'auth.*', 'components.copyright', 'kiosk', 'admin.reports.print', 'admin.reports.excel'],
            fn ($view) => $view->with('instansi', Setting::values()),
        );

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            Str::lower($request->string('email')->toString()).'|'.$request->ip(),
        ));

        // Per browser, plus a generous per-IP ceiling because the whole office may share one address.
        RateLimiter::for('kiosk', fn (Request $request) => [
            Limit::perMinute(60)->by('session:'.$request->session()->getId()),
            Limit::perMinute(900)->by('ip:'.$request->ip()),
        ]);
    }
}
