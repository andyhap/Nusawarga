<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

test('tamu diarahkan ke login saat mengakses audit log', function () {
    $this->get(route('pengurus.audit.index'))
        ->assertRedirect(route('login'));
});

test('akses audit log oleh warga, sekretaris, dan bendahara ditolak dengan 403', function (string $role) {
    $actor = asRole($role);

    $this->get(route('pengurus.audit.index'))
        ->assertForbidden();

    expect($actor->can('viewAny', AuditLog::class))->toBeFalse();
})->with('roles.non_ketua');

test('ketua dapat melihat halaman Pengurus/Audit/Index sesuai kontrak Inertia dan hanya baca', function () {
    $ketua = asKetua(['username' => 'ketua.rt66']);

    $logger = app(AuditLogger::class);
    $log = $logger->log(
        action: 'role.assigned',
        subject: $ketua,
        before: null,
        after: ['role' => 'sekretaris'],
        actor: $ketua,
    );

    $this->get(route('pengurus.audit.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Audit/Index')
            ->where('nav.pengurus', true)
            ->where('nav.items', ['dashboard', 'warga.kk', 'surat.antrian', 'surat.jenis', 'whatsapp.log', 'iuran.pembayaran', 'iuran.tunggakan', 'iuran.jenis', 'kas.buku', 'kas.laporan', 'bansos', 'informasi.kelola', 'pengaduan.antrian', 'inventaris.kelola', 'akun.kelola', 'audit'])
            ->where('filters', [
                'date_from' => '',
                'date_to' => '',
                'module' => '',
                'actor' => '',
            ])
            ->where('available_modules', ['role'])
            ->has('logs.data', 1)
            ->has('logs.meta', fn (Assert $meta) => $meta
                ->where('current_page', 1)
                ->where('per_page', 20)
                ->where('total', 1)
                ->etc())
            ->has('logs.links', fn (Assert $links) => $links
                ->hasAll(['prev', 'next']))
            ->where('logs.data.0.id', $log->id)
            ->where('logs.data.0.action', 'role.assigned')
            ->where('logs.data.0.module', 'role')
            ->where('logs.data.0.actor_label', 'ketua.rt66')
            ->where('logs.data.0.actor_public_id', $ketua->public_id)
            ->where('logs.data.0.after.role', 'sekretaris'));

    // AuditLogPolicy menolak semua aksi tulis meskipun oleh Ketua
    expect($ketua->can('viewAny', AuditLog::class))->toBeTrue()
        ->and($ketua->can('view', $log))->toBeTrue()
        ->and($ketua->can('create', AuditLog::class))->toBeFalse()
        ->and($ketua->can('update', $log))->toBeFalse()
        ->and($ketua->can('delete', $log))->toBeFalse();
});

test('filter tanggal, modul, dan pelaku pada audit log berfungsi dengan benar', function () {
    $ketua = asKetua(['username' => 'ketua.utama']);
    $sekretaris = User::factory()->sekretaris()->create(['username' => 'sekretaris.andi']);
    $logger = app(AuditLogger::class);

    Date::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Makassar'));
    $logger->log(
        action: 'auth.login',
        actor: $sekretaris,
    );

    Date::setTestNow(CarbonImmutable::parse('2026-12-10 15:30:00', 'Asia/Makassar'));
    $logger->log(
        action: 'role.assigned',
        actor: $ketua,
        after: ['role' => 'bendahara'],
    );

    Date::setTestNow(CarbonImmutable::parse('2026-12-12 20:00:00', 'Asia/Makassar'));
    $logger->log(
        action: 'account.created',
        actor: null,
        actorLabel: 'artisan',
    );
    Date::setTestNow();

    // Filter modul
    $this->get(route('pengurus.audit.index', ['module' => 'role']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.module', 'role')
            ->where('available_modules', ['account', 'auth', 'role'])
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'role.assigned'));

    // Filter pelaku berdasarkan actor_label (artisan)
    $this->get(route('pengurus.audit.index', ['actor' => 'artisan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.actor', 'artisan')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'account.created'));

    // Filter pelaku berdasarkan username (case-insensitive)
    $this->get(route('pengurus.audit.index', ['actor' => 'ANDI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'auth.login'));

    // Filter rentang tanggal (Asia/Makassar)
    $this->get(route('pengurus.audit.index', [
        'date_from' => '2026-12-09',
        'date_to' => '2026-12-11',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.date_from', '2026-12-09')
            ->where('filters.date_to', '2026-12-11')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'role.assigned'));

    // Filter tidak valid diabaikan secara aman tanpa error 500
    $this->get(route('pengurus.audit.index', [
        'date_from' => 'bukan-tanggal',
        'module' => 'invalid module!',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.date_from', '')
            ->where('filters.module', '')
            ->has('logs.data', 3));
});

test('paginasi audit log mematuhi default 20 dan batas maksimum 100 per halaman', function () {
    $ketua = asKetua();
    $logger = app(AuditLogger::class);

    for ($i = 0; $i < 25; $i++) {
        $logger->log(action: 'auth.login', actor: $ketua);
    }

    // Default 20
    $this->get(route('pengurus.audit.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 20)
            ->where('logs.meta.per_page', 20)
            ->where('logs.meta.total', 25)
            ->where('logs.meta.last_page', 2));

    // Batas maksimum 100
    $this->get(route('pengurus.audit.index', ['per_page' => 500]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 25)
            ->where('logs.meta.per_page', 100));
});
