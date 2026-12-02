<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Infra\Shared\Console\Commands\MakeActionCommand;
use Infra\Shared\Console\Commands\MakeDomainCommand;
use Infra\Shared\Console\Commands\MakeDtoCommand;
use Infra\Shared\Exceptions\ApiExceptionRenderer;
use Infra\Shared\Http\Middleware\ForceJsonResponse;
use Infra\Shared\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api/v1.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withCommands([
        MakeDomainCommand::class,
        MakeActionCommand::class,
        MakeDtoCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // Proxies come from config/trustedproxy.php, hosts from config/security.php.
        $middleware->trustProxies();
        $middleware->trustHosts(
            at: fn (): array => config('security.trusted_hosts'),
        );

        $middleware->append(SecurityHeaders::class);
        $middleware->prependToGroup('api', ForceJsonResponse::class);
        $middleware->throttleApi('api');

        // API clients get a 401 JSON response instead of a redirect to a login page.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'token',
            'refresh_token',
            'client_secret',
        ]);

        $exceptions->shouldRenderJsonWhen(
            fn ($request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(new ApiExceptionRenderer);
    })->create();
