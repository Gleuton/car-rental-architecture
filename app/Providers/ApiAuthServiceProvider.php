<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ApiAuth\Domain\Services\TokenAuthServiceInterface;
use App\Core\ApiAuth\Infra\Auth\JwtTokenAuthService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class ApiAuthServiceProvider extends ServiceProvider
{
    private const int LOGIN_ATTEMPTS_PER_MINUTE = 5;

    private const int TOKEN_REFRESHES_PER_MINUTE = 10;

    public function register(): void
    {
        $this->app->bind(
            TokenAuthServiceInterface::class,
            JwtTokenAuthService::class
        );
    }

    public function boot(): void
    {
        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(self::LOGIN_ATTEMPTS_PER_MINUTE)
            ->by(mb_strtolower($request->string('email')->toString()).'|'.$request->ip()));

        RateLimiter::for('token-refresh', static fn (Request $request): Limit => Limit::perMinute(self::TOKEN_REFRESHES_PER_MINUTE)
            ->by((string) $request->ip()));
    }
}
