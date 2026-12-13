<?php

use App\Logging\RedactSensitiveDataProcessor;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Inertia\Testing\AssertableInertia as Assert;
use Monolog\Level;
use Monolog\LogRecord;

it('attaches security headers to responses without HSTS outside production', function (): void {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');

    $csp = $response->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'")
        ->and($csp)->toContain("frame-ancestors 'none'")
        ->and($csp)->toContain("script-src 'self'");
});

it('allows the Vite dev server (127.0.0.1 and localhost) in the local hot-reload CSP', function (): void {
    $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
    file_put_contents($hotFile, 'http://127.0.0.1:5173');
    Vite::useHotFile($hotFile);
    app()->detectEnvironment(fn (): string => 'local');

    try {
        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        expect($csp)->toContain("font-src 'self' http://127.0.0.1:5173")
            ->and($csp)->toContain("script-src 'self' 'unsafe-inline' 'unsafe-eval' http://127.0.0.1:5173 http://localhost:5173")
            ->and($csp)->toContain("style-src 'self' 'unsafe-inline' http://127.0.0.1:5173 http://localhost:5173")
            ->and($csp)->toContain('connect-src \'self\' http://127.0.0.1:5173 http://localhost:5173 ws://127.0.0.1:5173 ws://localhost:5173');
    } finally {
        app()->detectEnvironment(fn (): string => 'testing');
        unlink($hotFile);
    }
});

it('attaches HSTS header in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('hides stack traces on 500 errors when APP_DEBUG is false', function (): void {
    config(['app.debug' => false]);

    Route::get('/_test/internal-error', function (): never {
        throw new RuntimeException('Detail internal rahasia yang tidak boleh bocor');
    });

    $htmlResponse = $this->get('/_test/internal-error');

    $htmlResponse->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 500));

    expect($htmlResponse->getContent())
        ->not->toContain('Detail internal rahasia')
        ->not->toContain('RuntimeException');

    $jsonResponse = $this->getJson('/_test/internal-error');

    $jsonResponse->assertStatus(500);
    expect($jsonResponse->getContent())
        ->not->toContain('Detail internal rahasia')
        ->not->toContain('trace');
});

it('redacts NIK, No. KK, passwords, and tokens from log records', function (): void {
    $processor = new RedactSensitiveDataProcessor;

    $record = new LogRecord(
        datetime: new DateTimeImmutable,
        channel: 'testing',
        level: Level::Info,
        message: 'Pencarian warga NIK 6408012345670001 dan KK 6408010101010099 gagal',
        context: [
            'nik' => '6408012345670001',
            'kk_number' => '6408010101010099',
            'password' => 'sandi-rahasia',
            'nested' => [
                'token' => 'secret-token-123',
                'note' => 'NIK 6408012345670002 ditemukan',
            ],
            'safe' => 'tetap-terlihat',
        ],
    );

    $sanitized = $processor($record);

    expect($sanitized->message)
        ->not->toContain('6408012345670001')
        ->not->toContain('6408010101010099')
        ->toContain('[REDACTED_ID]');

    expect($sanitized->context['nik'])->toBe('[REDACTED]')
        ->and($sanitized->context['kk_number'])->toBe('[REDACTED]')
        ->and($sanitized->context['password'])->toBe('[REDACTED]')
        ->and($sanitized->context['nested']['token'])->toBe('[REDACTED]')
        ->and($sanitized->context['nested']['note'])->not->toContain('6408012345670002')
        ->and($sanitized->context['safe'])->toBe('tetap-terlihat');
});
