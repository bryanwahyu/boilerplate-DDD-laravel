<?php

namespace Infra\Auth\Providers;

use Carbon\CarbonInterval;
use Domain\Auth\Contracts\CredentialVerifier;
use Domain\Auth\Contracts\TokenIssuer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Infra\Auth\Services\HashCredentialVerifier;
use Infra\Auth\Services\PassportTokenIssuer;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Passport;

final class AuthServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CredentialVerifier::class => HashCredentialVerifier::class,
        TokenIssuer::class => PassportTokenIssuer::class,
    ];

    public function register(): void
    {
        // Passport is headless here: only /oauth/token is exposed (see boot()).
        // Re-enable the authorize / device routes if you add those flows and their views.
        Passport::ignoreRoutes();
    }

    public function boot(): void
    {
        Route::post('oauth/token', [AccessTokenController::class, 'issueToken'])
            ->middleware(['throttle:auth'])
            ->name('passport.token');

        Passport::tokensExpireIn(CarbonInterval::minutes(config()->integer('security.passport.access_token_ttl_minutes')));
        Passport::refreshTokensExpireIn(CarbonInterval::days(config()->integer('security.passport.refresh_token_ttl_days')));
        Passport::personalAccessTokensExpireIn(CarbonInterval::days(config()->integer('security.passport.personal_token_ttl_days')));

        // Brute-force protection: per e-mail+IP, per IP, and per account across all IPs.
        RateLimiter::for('auth', function (Request $request): array {
            $perMinute = config()->integer('security.rate_limits.auth_per_minute');
            $email = $request->string('email')->trim()->lower()->toString();

            $limits = [
                Limit::perMinute($perMinute)->by('auth:'.$email.'|'.$request->ip()),
                Limit::perMinute($perMinute * 4)->by('auth-ip:'.$request->ip()),
            ];

            // Skipped without an e-mail (e.g. /oauth/token), or every such request would share one bucket.
            if ($email !== '') {
                $limits[] = Limit::perHour(config()->integer('security.rate_limits.auth_per_account_per_hour'))
                    ->by('auth-account:'.$email);
            }

            return $limits;
        });
    }
}
