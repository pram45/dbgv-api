<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();
    }

    /**
     * Batas laju request.
     *
     * Login dibatasi per kombinasi IP + username, bukan IP saja: satu kantor
     * dengan satu IP publik tidak boleh saling mengunci hanya karena satu
     * orang salah ketik password berkali-kali.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $username = (string) $request->input('username');

            return Limit::perMinute(5)
                ->by($username !== '' ? $username.'|'.$request->ip() : $request->ip());
        });

        // Endpoint export menyentuh seluruh tabel -> batasi lebih ketat.
        RateLimiter::for('export', function (Request $request) {
            return Limit::perMinute(10)->by((string) optional($request->user())->id ?: $request->ip());
        });
    }
}
