<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A whole company often shares one internet address, so the strict limit is per e-mail.
        RateLimiter::for('login', function (Request $request): array {
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';

            return [
                Limit::perMinute(6)->by('login-email|'.$email.'|'.$request->ip()),
                Limit::perMinute(100)->by('login-ip|'.$request->ip()),
            ];
        });
    }
}
