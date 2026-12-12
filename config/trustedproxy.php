<?php

$proxies = env('TRUSTED_PROXIES');
$normalizedProxies = is_string($proxies) ? trim($proxies) : $proxies;

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxy IP Addresses
    |--------------------------------------------------------------------------
    |
    | Kosongkan di lingkungan lokal. Di produksi/staging di balik reverse proxy
    | (Nginx host atau Traefik + Cloudflare Tunnel), isi IP/CIDR proxy atau `*`
    | bila container web hanya dapat dijangkau dari localhost/jaringan internal.
    |
    */

    'proxies' => ($normalizedProxies === '' || $normalizedProxies === null)
        ? null
        : $normalizedProxies,

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Proxy Headers Fallback
    |--------------------------------------------------------------------------
    |
    | Aktifkan hanya bila seluruh trafik publik masuk lewat Cloudflare Tunnel
    | dan reverse proxy di tengah (mis. Traefik tanpa forwardedHeaders.trustedIPs)
    | menimpa header X-Forwarded-For / X-Forwarded-Proto. Header CF-Connecting-IP
    | dan CF-Visitor hanya dibaca jika koneksi berasal dari trusted proxy.
    |
    */

    'trust_cloudflare_headers' => (bool) env('TRUST_CLOUDFLARE_HEADERS', false),

];
