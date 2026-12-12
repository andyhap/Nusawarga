<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('/_test/proxy-inspect', static fn (Request $request) => response()->json([
        'ip' => $request->ip(),
        'secure' => $request->isSecure(),
        'scheme' => $request->getScheme(),
    ]));
});

it('merespons 200 pada endpoint healthcheck /up', function (): void {
    $this->get('/up')->assertOk();
});

it('mengabaikan header proxy dan header Cloudflare saat TRUSTED_PROXIES kosong', function (): void {
    Config::set('trustedproxy.proxies', null);
    Config::set('trustedproxy.trust_cloudflare_headers', false);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.55',
            'X-Forwarded-Proto' => 'https',
            'CF-Connecting-IP' => '198.51.100.77',
            'CF-Visitor' => '{"scheme":"https"}',
        ])
        ->getJson('/_test/proxy-inspect');

    $response->assertOk()
        ->assertExactJson([
            'ip' => '127.0.0.1',
            'secure' => false,
            'scheme' => 'http',
        ]);
});

it('mempercayai X-Forwarded-For dan X-Forwarded-Proto dari proxy terpercaya (mode Nginx/Docker)', function (): void {
    Config::set('trustedproxy.proxies', '127.0.0.1');
    Config::set('trustedproxy.trust_cloudflare_headers', false);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.55',
            'X-Forwarded-Proto' => 'https',
            'CF-Connecting-IP' => '198.51.100.77',
        ])
        ->getJson('/_test/proxy-inspect');

    $response->assertOk()
        ->assertExactJson([
            'ip' => '203.0.113.55',
            'secure' => true,
            'scheme' => 'https',
        ]);
});

it('memulihkan IP klien dan HTTPS dari header Cloudflare saat di balik Cloudflare Tunnel + Traefik', function (): void {
    Config::set('trustedproxy.proxies', '*');
    Config::set('trustedproxy.trust_cloudflare_headers', true);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.100'])
        ->withHeaders([
            'X-Forwarded-For' => '127.0.0.1',
            'X-Forwarded-Proto' => 'http',
            'CF-Connecting-IP' => '198.51.100.77',
            'CF-Visitor' => '{"scheme":"https"}',
        ])
        ->getJson('/_test/proxy-inspect');

    $response->assertOk()
        ->assertExactJson([
            'ip' => '198.51.100.77',
            'secure' => true,
            'scheme' => 'https',
        ]);
});

it('menolak spoofing CF-Connecting-IP apabila pemanggil bukan trusted proxy', function (): void {
    Config::set('trustedproxy.proxies', '10.0.2.100');
    Config::set('trustedproxy.trust_cloudflare_headers', true);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
        ->withHeaders([
            'CF-Connecting-IP' => '198.51.100.1',
            'CF-Visitor' => '{"scheme":"https"}',
        ])
        ->getJson('/_test/proxy-inspect');

    $response->assertOk()
        ->assertExactJson([
            'ip' => '203.0.113.99',
            'secure' => false,
            'scheme' => 'http',
        ]);
});

it('mengabaikan CF-Connecting-IP yang tidak valid dan mempertahankan X-Forwarded-For', function (): void {
    Config::set('trustedproxy.proxies', '*');
    Config::set('trustedproxy.trust_cloudflare_headers', true);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.100'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.42',
            'CF-Connecting-IP' => 'bukan-ip-valid',
        ])
        ->getJson('/_test/proxy-inspect');

    $response->assertOk()
        ->assertJson([
            'ip' => '203.0.113.42',
        ]);
});
