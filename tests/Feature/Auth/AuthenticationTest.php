<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman login dirender sesuai kontrak Auth/Login dan shared props', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('status', null)
            ->where('app.name', config('app.name'))
            ->where('app.rt_label', config('nusawarga.rt_label'))
            ->where('auth.user', null)
            ->where('nav.pengurus', false)
            ->where('nav.items', [])
            ->where('counts.notifikasi_belum_dibaca', 0)
            ->where('flash.success', null)
            ->where('flash.error', null)
            ->where('flash.secret', null));
});

test('label RT di shared props diambil dari konfigurasi NUSAWARGA_RT_LABEL', function () {
    config()->set('nusawarga.rt_label', 'RT 05 Contoh Dummy');

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('app.rt_label', 'RT 05 Contoh Dummy'));
});

test('pengguna dapat login dengan username secara case-insensitive dan tercatat di audit', function () {
    $user = User::factory()->warga()->create([
        'username' => 'budi.santoso',
        'password' => Hash::make('rahasia123'),
        'must_change_password' => false,
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'BUDI.SANTOSO',
        'password' => 'rahasia123',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/');

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull();

    $log = AuditLog::query()->where('action', 'auth.login')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($user->id)
        ->and($log->actor_label)->toBe('budi.santoso')
        ->and($log->subject_id)->toBe((string) $user->id);
});

test('pengguna dengan must_change_password diarahkan ke halaman ganti sandi setelah login', function () {
    $user = User::factory()->warga()->mustChangePassword()->create([
        'username' => 'warga.baru',
        'password' => Hash::make('sementara1'),
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'warga.baru',
        'password' => 'sementara1',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('password.edit'));
});

test('login gagal dengan sandi salah, username tidak ada, atau akun nonaktif selalu memberi pesan umum yang sama', function () {
    $activeUser = User::factory()->warga()->create([
        'username' => 'warga.aktif',
        'password' => Hash::make('sandi123'),
    ]);

    $inactiveUser = User::factory()->warga()->inactive()->create([
        'username' => 'warga.nonaktif',
        'password' => Hash::make('sandi123'),
    ]);

    $cases = [
        ['username' => $activeUser->username, 'password' => 'sandi-salah'],
        ['username' => 'tidak.terdaftar', 'password' => 'sandi123'],
        ['username' => $inactiveUser->username, 'password' => 'sandi123'],
    ];

    foreach ($cases as $credentials) {
        $this->from(route('login'))
            ->post(route('login.store'), $credentials)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Username atau kata sandi salah.',
            ]);

        $this->assertGuest();
    }

    $failedLogs = AuditLog::query()->where('action', 'auth.login_failed')->get();
    expect($failedLogs)->toHaveCount(3);

    foreach ($failedLogs as $log) {
        expect($log->after)->toHaveKey('username')
            ->and($log->after)->not->toHaveKey('password');
    }
});

test('percobaan login ke-6 dalam 15 menit untuk username dan IP yang sama mendapat 429', function () {
    User::factory()->warga()->create([
        'username' => 'uji.throttle',
        'password' => Hash::make('sandi123'),
    ]);

    RateLimiter::clear('uji.throttle|127.0.0.1');

    for ($i = 1; $i <= 5; $i++) {
        $this->post(route('login.store'), [
            'username' => $i % 2 === 0 ? 'UJI.THROTTLE' : 'uji.throttle',
            'password' => 'salah-terus',
        ])->assertRedirect();
    }

    $response = $this->post(route('login.store'), [
        'username' => 'uji.throttle',
        'password' => 'sandi123',
    ]);

    $response->assertTooManyRequests();
    expect($response->getContent())->toContain('Terlalu banyak percobaan.');
});

test('percobaan login ke-21 dalam 15 menit dari IP yang sama mendapat 429', function () {
    for ($i = 1; $i <= 20; $i++) {
        $this->post(route('login.store'), [
            'username' => "user.ip.{$i}",
            'password' => 'salah-terus',
        ])->assertRedirect();
    }

    $this->post(route('login.store'), [
        'username' => 'user.ip.21',
        'password' => 'salah-terus',
    ])->assertTooManyRequests();
});

test('logout mencabut sesi dan tercatat di audit', function () {
    $user = asWarga(['username' => 'warga.keluar']);

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();

    $log = AuditLog::query()->where('action', 'auth.logout')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($user->id);
});

test('route sisa starter kit profile dan hapus akun sudah dihapus', function () {
    asWarga();

    $this->get('/settings/profile')->assertNotFound();
    $this->delete('/settings/profile')->assertNotFound();
    $this->get('/settings/security')->assertNotFound();
});
