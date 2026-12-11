<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('warga, sekretaris, dan bendahara ditolak mengubah peran atau menyerahkan peran Ketua', function (string $role) {
    $target = User::factory()->warga()->create();

    match ($role) {
        'warga' => asWarga(),
        'sekretaris' => asSekretaris(),
        'bendahara' => asBendahara(),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->put(route('pengurus.peran.update', $target), [
        'roles' => ['sekretaris'],
    ])->assertForbidden();

    $this->post(route('pengurus.peran.handover-ketua'), [
        'target_user_public_id' => $target->public_id,
    ])->assertForbidden();
})->with(['warga', 'sekretaris', 'bendahara']);

test('kontrak Pengurus/Akun/Index menampilkan flag manage_roles dan handover_ketua hanya untuk Ketua', function () {
    $ketua = User::factory()->ketua()->create(['username' => 'ketua.rt']);
    $warga = User::factory()->warga()->create(['username' => 'warga.biasa']);

    // Sebagai Sekretaris
    asSekretaris(['username' => 'sekretaris.rt']);

    $this->get(route('pengurus.akun.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Akun/Index')
            ->where('assignable_roles', ['sekretaris', 'bendahara'])
            ->where('current_ketua.public_id', $ketua->public_id)
            ->where('can.handover_ketua', false)
            ->where('accounts.data.2.public_id', $warga->public_id)
            ->where('accounts.data.2.can.manage_roles', false));

    // Sebagai Ketua
    $this->actingAs($ketua);

    $this->get(route('pengurus.akun.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Akun/Index')
            ->where('assignable_roles', ['sekretaris', 'bendahara'])
            ->where('current_ketua.public_id', $ketua->public_id)
            ->where('can.handover_ketua', true)
            ->where('accounts.data.0.public_id', $ketua->public_id)
            ->where('accounts.data.0.can.manage_roles', false)
            ->where('accounts.data.2.public_id', $warga->public_id)
            ->where('accounts.data.2.can.manage_roles', true));
});

test('ketua dapat menetapkan dan mencabut peran sekretaris/bendahara, mengaktifkan must_change_password, mencabut sesi, dan mencatat audit', function () {
    $warga = User::factory()->warga()->create([
        'username' => 'calon.pengurus',
        'must_change_password' => false,
    ]);

    DB::table('sessions')->insert([
        'id' => 'warga-role-session',
        'user_id' => $warga->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    $ketua = asKetua();

    // Tetapkan Sekretaris + Bendahara
    $this->put(route('pengurus.peran.update', $warga), [
        'roles' => ['sekretaris', 'bendahara'],
    ])->assertRedirect(route('pengurus.akun.index'))
        ->assertSessionHas('success');

    $warga->refresh()->load('userRoles');
    expect($warga->roleValues())->toBe(['warga', 'sekretaris', 'bendahara'])
        ->and($warga->must_change_password)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $warga->id)->exists())->toBeFalse();

    $assignedLogs = AuditLog::query()->where('action', 'role.assigned')->get();
    expect($assignedLogs)->toHaveCount(2)
        ->and($assignedLogs->first()->actor_user_id)->toBe($ketua->id);

    // Masukkan sesi lagi, lalu cabut Bendahara
    DB::table('sessions')->insert([
        'id' => 'pengurus-revoked-session',
        'user_id' => $warga->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    $this->put(route('pengurus.peran.update', $warga), [
        'roles' => ['sekretaris'],
    ])->assertRedirect(route('pengurus.akun.index'));

    $warga->refresh()->load('userRoles');
    expect($warga->roleValues())->toBe(['warga', 'sekretaris'])
        ->and(DB::table('sessions')->where('user_id', $warga->id)->exists())->toBeFalse();

    $revokedLog = AuditLog::query()->where('action', 'role.revoked')->latest('id')->first();
    expect($revokedLog)->not->toBeNull()
        ->and($revokedLog->after)->toMatchArray(['role' => 'bendahara']);
});

test('akun nonaktif tidak dapat diberi peran pengurus dan peran ketua tidak bisa ditetapkan lewat endpoint peran', function () {
    $inactive = User::factory()->warga()->inactive()->create();
    $active = User::factory()->warga()->create();
    asKetua();

    $this->put(route('pengurus.peran.update', $inactive), [
        'roles' => ['sekretaris'],
    ])->assertSessionHasErrors('roles');

    $this->put(route('pengurus.peran.update', $active), [
        'roles' => ['ketua'],
    ])->assertSessionHasErrors('roles.0');
});

test('serah terima Ketua memindahkan peran secara atomik, mencabut sesi keduanya, dan Ketua lama langsung kehilangan akses Ketua', function () {
    $calonKetua = User::factory()->warga()->create([
        'username' => 'ketua.baru',
        'must_change_password' => false,
    ]);
    $ketuaLama = asKetua(['username' => 'ketua.lama']);

    DB::table('sessions')->insert([
        [
            'id' => 'ketua-lama-session',
            'user_id' => $ketuaLama->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => Date::now()->getTimestamp(),
        ],
        [
            'id' => 'calon-ketua-session',
            'user_id' => $calonKetua->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => Date::now()->getTimestamp(),
        ],
    ]);

    $response = $this->post(route('pengurus.peran.handover-ketua'), [
        'target_user_public_id' => $calonKetua->public_id,
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();

    // Database menjamin tepat satu Ketua
    expect(UserRole::query()->where('role', Role::Ketua->value)->count())->toBe(1);

    $ketuaLama->refresh()->load('userRoles');
    $calonKetua->refresh()->load('userRoles');

    expect($ketuaLama->isKetua())->toBeFalse()
        ->and($calonKetua->isKetua())->toBeTrue()
        ->and($calonKetua->must_change_password)->toBeTrue()
        ->and(DB::table('sessions')->whereIn('user_id', [$ketuaLama->id, $calonKetua->id])->exists())->toBeFalse();

    // Ketua lama langsung kehilangan akses Ketua di request berikutnya
    $this->actingAs($ketuaLama)
        ->put(route('pengurus.peran.update', $calonKetua), ['roles' => ['sekretaris']])
        ->assertForbidden();

    $log = AuditLog::query()->where('action', 'role.ketua_handed_over')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_user_id)->toBe($ketuaLama->id)
        ->and($log->before)->toMatchArray(['ketua_username' => 'ketua.lama'])
        ->and($log->after)->toMatchArray(['ketua_username' => 'ketua.baru']);
});

test('serah terima Ketua menolak akun nonaktif atau diri sendiri', function () {
    $inactive = User::factory()->warga()->inactive()->create();
    $ketua = asKetua();

    $this->post(route('pengurus.peran.handover-ketua'), [
        'target_user_public_id' => $inactive->public_id,
    ])->assertSessionHasErrors('target_user_public_id');

    $this->post(route('pengurus.peran.handover-ketua'), [
        'target_user_public_id' => $ketua->public_id,
    ])->assertSessionHasErrors('target_user_public_id');
});
