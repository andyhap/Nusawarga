<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

/**
 * Penanganan header reverse proxy (Nginx/Traefik) serta dukungan opsional
 * `CF-Connecting-IP` dan `CF-Visitor` ketika berada di balik Cloudflare Tunnel
 * + Traefik tanpa `forwardedHeaders.trustedIPs`.
 */
class TrustProxies extends Middleware
{
    public function handle(Request $request, Closure $next)
    {
        return parent::handle($request, function (Request $trustedRequest) use ($next) {
            if ($this->shouldApplyCloudflareHeaders($trustedRequest)) {
                $this->applyCloudflareHeaders($trustedRequest);
            }

            return $next($trustedRequest);
        });
    }

    private function shouldApplyCloudflareHeaders(Request $request): bool
    {
        if (! (bool) config('trustedproxy.trust_cloudflare_headers', false)) {
            return false;
        }

        return $request->isFromTrustedProxy();
    }

    private function applyCloudflareHeaders(Request $request): void
    {
        $cfIp = $request->headers->get('CF-Connecting-IP');

        if (is_string($cfIp)) {
            $cfIp = trim($cfIp);

            if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
                $request->headers->set('X-Forwarded-For', $cfIp);
                $request->server->set('HTTP_X_FORWARDED_FOR', $cfIp);
            }
        }

        $cfVisitor = $request->headers->get('CF-Visitor');

        if (is_string($cfVisitor) && $cfVisitor !== '') {
            $decoded = json_decode($cfVisitor, true);

            if (is_array($decoded) && ($decoded['scheme'] ?? null) === 'https') {
                $request->headers->set('X-Forwarded-Proto', 'https');
                $request->server->set('HTTP_X_FORWARDED_PROTO', 'https');
                $request->headers->set('X-Forwarded-Port', '443');
                $request->server->set('HTTP_X_FORWARDED_PORT', '443');
            }
        }
    }
}
