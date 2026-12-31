<?php

/*
| Proxies whose X-Forwarded-* headers are believed (PRD-04, HARD-7). None by
| default: otherwise anyone who reaches the origin can forge their address and
| slip past the per-address rate limits. Behind cloudflared on the same host set
| TRUSTED_PROXIES=127.0.0.1,::1.
*/

return [
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
