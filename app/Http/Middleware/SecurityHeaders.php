<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        if (app()->isLocal() && Vite::isRunningHot()) {
            $hotUrl = trim((string) file_get_contents(Vite::hotFile()));

            // Plugin Inertia menulis URL CSS dev dengan "localhost", sedangkan file hot memakai "127.0.0.1".
            $loopbackAlias = match (true) {
                str_contains($hotUrl, '://127.0.0.1:') => str_replace('://127.0.0.1:', '://localhost:', $hotUrl),
                str_contains($hotUrl, '://localhost:') => str_replace('://localhost:', '://127.0.0.1:', $hotUrl),
                default => null,
            };
            $hotSources = trim($hotUrl.' '.$loopbackAlias);
            $wsSources = preg_replace('/\bhttp(s?):\/\//i', 'ws$1://', $hotSources) ?? $hotSources;

            return implode('; ', [
                "default-src 'self'",
                "img-src 'self' data: blob: {$hotSources}",
                "font-src 'self' {$hotSources}",
                "style-src 'self' 'unsafe-inline' {$hotSources}",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$hotSources}",
                "connect-src 'self' {$hotSources} {$wsSources}",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: blob:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }
}
