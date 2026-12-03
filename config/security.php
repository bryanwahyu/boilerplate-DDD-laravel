<?php

return [
    /*
    | Hosts the app answers to. Requests for other Host headers get a 400.
    | Defaults to APP_URL's host and its subdomains.
    */
    'trusted_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_HOSTS', '')),
    ))),

    /*
    | Serve docs/openapi.yaml at GET /api/v1/openapi.yaml for anyone.
    | Set to false to keep the contract private. Off by default in production.
    */
    'api_docs_public' => (bool) env('API_DOCS_PUBLIC', env('APP_ENV', 'production') !== 'production'),

    'rate_limits' => [
        'api_per_minute' => (int) env('RATE_LIMIT_API', 60),
        'auth_per_minute' => (int) env('RATE_LIMIT_AUTH', 5),
        // Per account across all IPs: stops brute force spread over many addresses.
        'auth_per_account_per_hour' => (int) env('RATE_LIMIT_AUTH_ACCOUNT', 20),
    ],

    'passport' => [
        'access_token_ttl_minutes' => (int) env('PASSPORT_ACCESS_TOKEN_TTL', 60),
        'refresh_token_ttl_days' => (int) env('PASSPORT_REFRESH_TOKEN_TTL', 14),
        'personal_token_ttl_days' => (int) env('PASSPORT_PERSONAL_TOKEN_TTL', 7),
    ],

    'headers' => [
        'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
    ],
];
