<?php

/*
| Proxies whose X-Forwarded-* headers are trusted: comma separated IPs or CIDR
| ranges. Leave empty when clients reach the app directly. Use "*" only when
| the app can never be reached except through your own load balancer.
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
