<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->getKey() ?: $request->ip());
        });

        // Otentikasi kanal WebSocket memakai guard sesi `web` (halaman Blade),
        // bukan Sanctum murni, agar browser yang sudah login bisa direktori
        // /broadcasting/auth. Rute hanya didaftarkan bila driver aktif.
        if (config('broadcasting.default') !== 'null') {
            Broadcast::routes(['middleware' => ['web']]);
        }
    }
}
