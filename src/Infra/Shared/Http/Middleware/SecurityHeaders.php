<?php

namespace Infra\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    private const ALWAYS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
    ];

    /** JSON never loads sub-resources, is never framed and must not sit in shared caches. */
    private const API = [
        'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
        'Cache-Control' => 'no-store, private',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $defaults = self::ALWAYS;

        if ($request->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age='.config()->integer('security.headers.hsts_max_age').'; includeSubDomains';
        }

        // Defaults never overwrite a header a controller set on purpose.
        foreach ($defaults as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // API policy always wins (Symfony pre-fills Cache-Control, so it must be overwritten).
        if ($request->is('api/*')) {
            $response->headers->add(self::API);
        }

        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
