<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('database menjamin tepat satu Ketua lewat partial unique index one_ketua', function () {
    User::factory()->ketua()->create();

    $secondUser = User::factory()->warga()->create();

    expect(fn () => UserRole::query()->create([
        'user_id' => $secondUser->id,
        'role' => Role::Ketua,
        'assigned_at' => Date::now(),
    ]))->toThrow(QueryException::class);
});

test('warga dan bendahara ditolak mengakses manajemen akun pengurus', function (string $role) {
    $target = User::factory()->warga()->create();

    match ($role) {
        'warga' => asWarga(),
        'bendahara' => asBendahara(),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->get(route('pengurus.akun.index'))->assertForbidden();
    $this->post(route('pengurus.akun.store'), ['username' => 'akun.baru'])->assertForbidden();
    $this->patch(route('pengurus.akun.update', $target), ['is_active' => false])->assertForbidden();
    $this->post(route('pengurus.akun.reset-password', $target))->assertForbidden();
})->with(['warga', 'bendahara']);

test('halaman Pengurus/Akun/Index memenuhi kontrak Inertia dan flag can per peran', function () {
    $ketua = User::factory()->ketua()->create(['username' => 'ketua.rt']);
    $warga = User::factory()->warga()->create(['username' => 'warga.satu']);
    $sekretaris = asSekretaris(['username' => 'sekretaris.rt']);

    $this->get(route('pengurus.akun.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Akun/Index')
            ->where('auth.user.public_id', $sekretaris->public_id)
            ->where('auth.user.username', 'sekretaris.rt')
            ->where('auth.user.roles', ['warga', 'sekretaris'])
            ->where('nav.pengurus', true)
            ->where('nav.items', ['warga.kk', 'warga.perubahan', 'warga.impor', 'surat.antrian', 'surat.jenis', 'whatsapp.log', 'kas.buku', 'bansos', 'informasi.kelola', 'pengaduan.antrian', 'inventaris.kelola', 'akun.kelola'])
            ->where('can.create', true)
            ->where('filters.q', '')
            ->where('filters.status', 'semua')
            ->has('accounts.data', 3)
            ->has('accounts.meta', fn (Assert $meta) => $meta
                ->where('current_page', 1)
                ->where('total', 3)
                ->etc())
            ->has('accounts.links', fn (Assert $links) => $links
                ->hasAll(['prev', 'next']))
            ->where('accounts.data.0.public_id', $ketua->public_id)
            ->where('accounts.data.0.can.update', false)
            ->where('accounts.data.0.can.reset_password', false)
            ->where('accounts.data.0.can.deactivate', false)
            ->where('accounts.data.2.public_id', $warga->public_id)
            ->where('accounts.data.2.can.update', true)
            ->where('accounts.data.2.can.reset_password', true)
            ->where('accounts.data.2.can.deactivate', true));
});

test('sekretaris dapat membuat akun baru dengan sandi sementara 10 karakter tanpa karakter ambigu via flash.secret', function () {
    $sekretaris = asSekretaris();

    $response = $this->post(route('pengurus.akun.store'), [
        'username' => 'Warga.Baru_01',
    ]);

    $response->assertRedirect(route('pengurus.akun.index'))
        ->assertSessionHas('success');

    $secret = session('secret');
    expect($secret)->toBeString()
        ->and(strlen($secret))->toBe(10)
        ->and(preg_match('/[0Oo1lIi]/', $secret))->toBe(0);

    $created = User::query()->where('username', 'warga.baru_01')->first();
    expect($created)->not->toBeNull()
        ->and($created->must_change_password)->toBeTrue()
        ->and($created->is_active)->toBeTrue()
        ->and($created->roleValues())->toBe(['warga'])
        ->and(Hash::check($secret, $created->password))->toBeTrue();

    // Duplikat case-insensitive ditolak
    $this->post(route('pengurus.akun.store'), [
        'username' => 'WARGA.BARU_01',
    ])->assertSessionHasErrors('username');

    // Format username salah ditolak
    $this->post(route('pengurus.akun.store'), [
        'username' => 'ab',
    ])->assertSessionHasErrors('username');

    $log = AuditLog::query()->where('action', 'account.created')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($sekretaris->id)
        ->and(json_encode($log->after))->not->toContain($secret);
});

test('reset sandi oleh sekretaris mencabut semua sesi target, namun sekretaris tidak bisa mereset Ketua', function () {
    $ketua = User::factory()->ketua()->create(['username' => 'ketua.utama']);
    $warga = User::factory()->warga()->create([
        'username' => 'warga.lupa',
        'must_change_password' => false,
    ]);

    DB::table('sessions')->insert([
        'id' => 'warga-active-session',
        'user_id' => $warga->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    $sekretaris = asSekretaris();

    // Sekretaris tidak bisa mereset Ketua
    $this->post(route('pengurus.akun.reset-password', $ketua))->assertForbidden();

    // Sekretaris bisa mereset warga
    $response = $this->post(route('pengurus.akun.reset-password', $warga));

    $response->assertRedirect(route('pengurus.akun.index'))
        ->assertSessionHas('success');

    $secret = session('secret');
    expect($secret)->toBeString()
        ->and(strlen($secret))->toBe(10);

    $warga->refresh();
    expect($warga->must_change_password)->toBeTrue()
        ->and(Hash::check($secret, $warga->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $warga->id)->exists())->toBeFalse();

    $log = AuditLog::query()->where('action', 'account.password_reset')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($sekretaris->id)
        ->and($log->subject_id)->toBe((string) $warga->id);
});

test('ketua dapat mereset sandi sekretaris dan warga', function () {
    $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
    asKetua();

    $this->post(route('pengurus.akun.reset-password', $sekretaris))
        ->assertRedirect(route('pengurus.akun.index'))
        ->assertSessionHas('secret');

    expect($sekretaris->refresh()->must_change_password)->toBeTrue();
});

test('menonaktifkan akun mencabut sesi dan menggagalkan login; Ketua aktif tidak bisa dinonaktifkan', function () {
    $warga = User::factory()->warga()->create([
        'username' => 'warga.pindah',
        'password' => Hash::make('sandi123'),
        'is_active' => true,
    ]);

    DB::table('sessions')->insert([
        'id' => 'warga-deactivated-session',
        'user_id' => $warga->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    $ketua = asKetua(['username' => 'ketua.aktif']);

    // Ketua aktif tidak bisa dinonaktifkan bahkan oleh Ketua sendiri
    $this->patch(route('pengurus.akun.update', $ketua), [
        'is_active' => false,
    ])->assertSessionHasErrors('is_active');

    expect($ketua->refresh()->is_active)->toBeTrue();

    // Nonaktifkan warga
    $this->patch(route('pengurus.akun.update', $warga), [
        'is_active' => false,
    ])->assertRedirect(route('pengurus.akun.index'));

    expect($warga->refresh()->is_active)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $warga->id)->exists())->toBeFalse();

    $log = AuditLog::query()->where('action', 'account.deactivated')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_id)->toBe((string) $warga->id);

    // Login akun nonaktif gagal dengan pesan umum
    $this->post(route('logout'));
    $this->post(route('login.store'), [
        'username' => 'warga.pindah',
        'password' => 'sandi123',
    ])->assertSessionHasErrors([
        'username' => 'Username atau kata sandi salah.',
    ]);
});
