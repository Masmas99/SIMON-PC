<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        RateLimiter::for('login', function (Request $request) {
            $username = strtolower(trim((string) $request->input('username', '')));

            return Limit::perMinute(15)->by($username . '|' . $request->ip());
        });

        RateLimiter::for('agent-api', function (Request $request) {
            $key = trim((string) ($request->input('agent_uuid') ?: $request->header('X-Agent-Uuid') ?: $request->ip()));

            return Limit::perMinute(120)->by($key);
        });

        RateLimiter::for('agent-register', function (Request $request) {
            $key = trim((string) ($request->input('agent_uuid') ?: $request->ip()));

            return Limit::perMinute(30)->by($key);
        });
    }
}
