<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Http\Middleware\PengurusIdleTimeout;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('akun dengan must_change_password tidak bisa membuka route lain selain ganti sandi dan logout', function () {
    asWarga(['must_change_password' => true]);

    $this->get(route('dashboard'))->assertRedirect(route('password.edit'));
    $this->get(route('home'))->assertRedirect(route('password.edit'));

    $this->get(route('password.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Akun/KataSandi')
            ->where('must_change_password', true)
            ->where('min_password_length', 6)
            ->where('max_password_bytes', 72));

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('kebijakan panjang sandi: warga min 6, pengurus min 8, maks 72 byte', function () {
    $warga = asWarga(['password' => Hash::make('sandi123')]);

    $this->put(route('password.update'), [
        'current_password' => 'sandi123',
        'password' => '12345',
        'password_confirmation' => '12345',
    ])->assertSessionHasErrors('password');

    $this->put(route('password.update'), [
        'current_password' => 'sandi123',
        'password' => str_repeat('a', 73),
        'password_confirmation' => str_repeat('a', 73),
    ])->assertSessionHasErrors('password');

    $this->put(route('password.update'), [
        'current_password' => 'sandi123',
        'password' => '123456',
        'password_confirmation' => '123456',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('123456', $warga->refresh()->password))->toBeTrue();

    $sekretaris = asSekretaris(['password' => Hash::make('pengurus123')]);

    $this->get(route('password.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Akun/KataSandi')
            ->where('min_password_length', 8));

    $this->put(route('password.update'), [
        'current_password' => 'pengurus123',
        'password' => '1234567',
        'password_confirmation' => '1234567',
    ])->assertSessionHasErrors('password');

    $this->put(route('password.update'), [
        'current_password' => 'pengurus123',
        'password' => '12345678',
        'password_confirmation' => '12345678',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('12345678', $sekretaris->refresh()->password))->toBeTrue();
});

test('ganti sandi sendiri wajib sandi lama, mencabut sesi lain, dan tercatat di audit', function () {
    $user = asWarga([
        'password' => Hash::make('sandilama1'),
        'must_change_password' => true,
    ]);

    DB::table('sessions')->insert([
        [
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => Date::now()->getTimestamp(),
        ],
    ]);

    $this->put(route('password.update'), [
        'current_password' => 'salah-lama',
        'password' => 'sandibaru1',
        'password_confirmation' => 'sandibaru1',
    ])->assertSessionHasErrors('current_password');

    $response = $this->put(route('password.update'), [
        'current_password' => 'sandilama1',
        'password' => 'sandibaru1',
        'password_confirmation' => 'sandibaru1',
    ]);

    $response->assertRedirect('/')
        ->assertSessionHas('success');

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and(Hash::check('sandibaru1', $user->password))->toBeTrue();

    expect(DB::table('sessions')->where('id', 'other-device-session')->exists())->toBeFalse();

    $log = AuditLog::query()->where('action', 'account.password_changed')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($user->id);
});

test('akun pengurus yang idle lebih dari 8 jam dikeluarkan dengan pesan Sesi berakhir', function () {
    $sekretaris = asSekretaris();

    $this->get(route('dashboard'))->assertOk();

    // Tepat 8 jam masih boleh
    $this->travel(8)->hours();
    $this->get(route('dashboard'))->assertOk();
    $this->assertAuthenticatedAs($sekretaris);

    // Lebih dari 8 jam setelah aktivitas terakhir -> logout
    $this->travel(8 * 60 + 1)->minutes();
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Sesi berakhir.');

    $this->assertGuest();

    $log = AuditLog::query()
        ->where('action', 'auth.logout')
        ->where('actor_user_id', $sekretaris->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->after)->toMatchArray(['reason' => 'idle_timeout']);
});

test('akun warga yang idle lebih dari 8 jam tidak dikeluarkan', function () {
    $warga = asWarga();

    $this->withSession([PengurusIdleTimeout::SESSION_KEY => Date::now()->getTimestamp()])
        ->get(route('dashboard'))
        ->assertOk();

    $this->travel(24)->hours();

    $this->get(route('dashboard'))->assertOk();
    $this->assertAuthenticatedAs($warga);
});

test('konfigurasi lifetime sesi default adalah 43200 menit dengan driver database', function () {
    expect(config('session.lifetime'))->toBe(43200)
        ->and(config('session.expire_on_close'))->toBeFalse();
});
