<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

test('artisan nusawarga:ketua:assign --create membuat akun Ketua bootstrap dan mencatat audit artisan', function () {
    $this->artisan('nusawarga:ketua:assign', [
        'username' => 'ketua.bootstrap',
        '--create' => true,
    ])
        ->expectsConfirmation(
            "Buat akun baru 'ketua.bootstrap' dan tetapkan sebagai Ketua RT? Peran Ketua lama (jika ada) akan dicabut.",
            'yes',
        )
        ->expectsOutputToContain("Akun Ketua bootstrap 'ketua.bootstrap' berhasil dibuat.")
        ->expectsOutputToContain('Kata sandi sementara (hanya tampil sekali):')
        ->assertSuccessful();

    $ketua = User::query()->with('userRoles')->where('username', 'ketua.bootstrap')->first();
    expect($ketua)->not->toBeNull()
        ->and($ketua->household_id)->toBeNull()
        ->and($ketua->must_change_password)->toBeTrue()
        ->and($ketua->isKetua())->toBeTrue();

    $log = AuditLog::query()->where('action', 'role.ketua_handed_over')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBeNull()
        ->and($log->actor_label)->toBe('artisan');
});

test('artisan nusawarga:ketua:assign memulihkan peran Ketua ke akun yang ada, mencabut Ketua lama dan sesinya', function () {
    $ketuaLama = User::factory()->ketua()->create(['username' => 'ketua.lama']);
    $calon = User::factory()->warga()->create([
        'username' => 'ketua.pemulihan',
        'must_change_password' => false,
    ]);

    DB::table('sessions')->insert([
        'id' => 'ketua-lama-artisan-session',
        'user_id' => $ketuaLama->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    $this->artisan('nusawarga:ketua:assign', [
        'username' => 'ketua.pemulihan',
    ])
        ->expectsConfirmation(
            "Tetapkan 'ketua.pemulihan' sebagai Ketua RT? Peran Ketua lama akan dicabut dan sesi terdampak dihapus.",
            'yes',
        )
        ->expectsOutputToContain("Peran Ketua RT berhasil ditetapkan ke 'ketua.pemulihan'.")
        ->assertSuccessful();

    expect(UserRole::query()->where('role', Role::Ketua->value)->count())->toBe(1)
        ->and($ketuaLama->refresh()->load('userRoles')->isKetua())->toBeFalse()
        ->and($calon->refresh()->load('userRoles')->isKetua())->toBeTrue()
        ->and($calon->must_change_password)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $ketuaLama->id)->exists())->toBeFalse();

    $log = AuditLog::query()->where('action', 'role.ketua_handed_over')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_label)->toBe('artisan')
        ->and($log->before)->toMatchArray(['ketua_username' => 'ketua.lama'])
        ->and($log->after)->toMatchArray(['ketua_username' => 'ketua.pemulihan']);
});

test('artisan nusawarga:ketua:assign membatalkan jika konfirmasi ditolak', function () {
    $ketuaLama = User::factory()->ketua()->create(['username' => 'ketua.tetap']);
    $calon = User::factory()->warga()->create(['username' => 'calon.batal']);

    $this->artisan('nusawarga:ketua:assign', [
        'username' => 'calon.batal',
    ])
        ->expectsConfirmation(
            "Tetapkan 'calon.batal' sebagai Ketua RT? Peran Ketua lama akan dicabut dan sesi terdampak dihapus.",
            'no',
        )
        ->expectsOutputToContain('Dibatalkan.')
        ->assertFailed();

    expect($ketuaLama->refresh()->load('userRoles')->isKetua())->toBeTrue()
        ->and($calon->refresh()->load('userRoles')->isKetua())->toBeFalse();
});

test('artisan nusawarga:ketua:assign menolak akun nonaktif, format salah, atau --link-household sebelum tabel households ada', function () {
    User::factory()->warga()->inactive()->create(['username' => 'warga.nonaktif']);

    $this->artisan('nusawarga:ketua:assign', ['username' => 'ab'])
        ->assertFailed();

    $this->artisan('nusawarga:ketua:assign', ['username' => 'warga.nonaktif'])
        ->assertFailed();

    $this->artisan('nusawarga:ketua:assign', [
        'username' => 'ketua.baru',
        '--create' => true,
        '--link-household' => '01J1234567890ABCDEFGHJKLMN',
    ])->assertFailed();
});
