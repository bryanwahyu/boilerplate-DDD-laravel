<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $production = $this->app->isProduction();

        // Fail loudly in dev/test on lazy loading (N+1), unknown attributes and
        // silently dropped mass-assignment.
        Model::shouldBeStrict(! $production);

        // Block migrate:fresh, db:wipe, etc. against production.
        DB::prohibitDestructiveCommands($production);

        if ($production) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => $production
            ? Password::min(12)->letters()->mixedCase()->numbers()->symbols()->uncompromised()
            : Password::min(8));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            config()->integer('security.rate_limits.api_per_minute'),
        )->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}
