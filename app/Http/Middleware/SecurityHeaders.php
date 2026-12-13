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
            $wsUrl = preg_replace('/^http/i', 'ws', $hotUrl) ?? $hotUrl;

            return implode('; ', [
                "default-src 'self'",
                "img-src 'self' data: blob: {$hotUrl}",
                "font-src 'self' {$hotUrl}",
                "style-src 'self' 'unsafe-inline' {$hotUrl}",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$hotUrl}",
                "connect-src 'self' {$hotUrl} {$wsUrl}",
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
