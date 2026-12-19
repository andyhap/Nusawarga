<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Informasi\Enums\EmergencyContactCategory;
use App\Domain\Informasi\Models\Announcement;
use App\Domain\Informasi\Models\EmergencyContact;
use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventRsvp;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Helper membuat KK + 1 kepala keluarga aktif + akun user.
 */
function makeInfoHouseholdUser(
    string $username,
    string $headName,
    Role $role = Role::Warga,
    ResidencyStatus $residency = ResidencyStatus::Tetap,
    HouseholdStatus $householdStatus = HouseholdStatus::Aktif,
): array {
    $household = Household::factory()->create([
        'residency_status' => $residency,
        'status' => $householdStatus,
    ]);

    Resident::factory()->create([
        'household_id' => $household->id,
        'full_name' => $headName,
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
        'gender' => Gender::LakiLaki,
        'birth_date' => CarbonImmutable::parse('1990-05-10'),
        'status' => ResidentStatus::Aktif,
    ]);

    $user = userWithRole($role, [
        'username' => $username,
        'household_id' => $household->id,
    ]);

    return [$user, $household];
}

test('hanya sekretaris dan ketua yang dapat mengelola pengumuman, kegiatan, dan kontak darurat', function (string $roleName, bool $allowed): void {
    $role = Role::from($roleName);
    [$user] = makeInfoHouseholdUser("user.{$roleName}", "Kepala {$roleName}", $role);

    $event = Event::query()->create([
        'title' => 'Kerja Bakti RT',
        'location' => 'Lapangan RT 66',
        'starts_at' => Date::now()->addDays(2),
        'ends_at' => Date::now()->addDays(2)->addHours(3),
    ]);

    $announcement = Announcement::query()->create([
        'title' => 'Pengumuman Awal',
        'body_html' => '<p>Isi pengumuman.</p>',
        'published_at' => Date::now()->subHour(),
    ]);

    $contact = EmergencyContact::query()->create([
        'category' => EmergencyContactCategory::Damkar,
        'name' => 'Damkar Sangatta',
        'phone' => '113',
        'sort_order' => 1,
    ]);

    $expectedStatus = $allowed ? 200 : 403;

    $this->actingAs($user)->get(route('pengurus.pengumuman.index'))->assertStatus($expectedStatus);
    $this->actingAs($user)->get(route('pengurus.kegiatan.index'))->assertStatus($expectedStatus);
    $this->actingAs($user)->get(route('pengurus.kegiatan.recap', $event))->assertStatus($expectedStatus);
    $this->actingAs($user)->get(route('pengurus.kontak-darurat.index'))->assertStatus($expectedStatus);

    if (! $allowed) {
        $this->actingAs($user)->post(route('pengurus.pengumuman.store'), [
            'title' => 'Tidak Boleh',
            'body_html' => '<p>Coba</p>',
        ])->assertForbidden();

        $this->actingAs($user)->put(route('pengurus.pengumuman.update', $announcement), [
            'title' => 'Ubah',
            'body_html' => '<p>Ubah</p>',
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('pengurus.pengumuman.destroy', $announcement))->assertForbidden();

        $this->actingAs($user)->post(route('pengurus.kegiatan.store'), [
            'title' => 'Kegiatan Ilegal',
            'location' => 'RT',
            'starts_at' => Date::now()->addDay()->toIso8601String(),
            'ends_at' => Date::now()->addDay()->addHours(2)->toIso8601String(),
        ])->assertForbidden();

        $this->actingAs($user)->post(route('pengurus.kontak-darurat.store'), [
            'category' => 'polisi',
            'name' => 'Polsek',
            'phone' => '110',
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('pengurus.kontak-darurat.destroy', $contact))->assertForbidden();
    }
})->with([
    'warga ditolak' => ['warga', false],
    'bendahara ditolak' => ['bendahara', false],
    'sekretaris diizinkan' => ['sekretaris', true],
    'ketua diizinkan' => ['ketua', true],
]);

test('pengumuman disanitasi HTMLPurifier, gambar disimpan privat, dan beranda menampilkan aktif tersemat di atas', function (): void {
    Storage::fake('local');

    [$sekretaris] = makeInfoHouseholdUser('sekretaris.info', 'Sekretaris RT', Role::Sekretaris);
    [$warga] = makeInfoHouseholdUser('warga.info', 'Warga RT', Role::Warga);

    $image = UploadedFile::fake()->image('spanduk.jpg', 800, 600);

    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengumuman.store'), [
            'title' => 'Rapat Warga Bulanan',
            'body_html' => '<p>Halo <strong>Warga</strong></p><script>alert(1)</script><img src="https://evil.test/x.png" onerror="alert(1)">',
            'image' => $image,
            'is_pinned' => true,
            'published_at' => Date::now()->subMinutes(10)->toIso8601String(),
            'expires_at' => Date::now()->addDays(5)->toIso8601String(),
        ])
        ->assertRedirect(route('pengurus.pengumuman.index'));

    $pinned = Announcement::query()->where('title', 'Rapat Warga Bulanan')->firstOrFail();

    expect($pinned->body_html)
        ->toContain('<p>Halo <strong>Warga</strong></p>')
        ->not->toContain('<script>')
        ->not->toContain('onerror')
        ->not->toContain('<img');
    expect($pinned->image_path)->not->toBeNull();
    Storage::disk('local')->assertExists($pinned->image_path);

    // Pengumuman biasa terbaru, terjadwal, dan kedaluwarsa.
    $regular = Announcement::query()->create([
        'title' => 'Info Ronda Malam',
        'body_html' => '<p>Jadwal ronda minggu ini.</p>',
        'is_pinned' => false,
        'published_at' => Date::now()->subMinute(),
    ]);

    $scheduled = Announcement::query()->create([
        'title' => 'Pengumuman Terjadwal',
        'body_html' => '<p>Belum terbit.</p>',
        'published_at' => Date::now()->addDays(2),
    ]);

    $expired = Announcement::query()->create([
        'title' => 'Pengumuman Kedaluwarsa',
        'body_html' => '<p>Sudah lewat.</p>',
        'published_at' => Date::now()->subDays(5),
        'expires_at' => Date::now()->subDay(),
    ]);

    // Warga melihat beranda: hanya aktif, tersemat di urutan pertama.
    $this->actingAs($warga)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Beranda')
            ->has('announcements.data', 2)
            ->where('announcements.data.0.public_id', $pinned->public_id)
            ->where('announcements.data.0.is_pinned', true)
            ->where('announcements.data.0.image_url', '/files/pengumuman/'.$pinned->public_id)
            ->where('announcements.data.1.public_id', $regular->public_id));

    // Gambar pengumuman aktif dapat diakses warga via PrivateFileDownloadController.
    $this->actingAs($warga)
        ->get('/files/pengumuman/'.$pinned->public_id)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Warga melihat detail pengumuman aktif, tetapi mendapat 404 untuk terjadwal & kedaluwarsa.
    $this->actingAs($warga)
        ->get(route('pengumuman.show', $pinned))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengumuman/Show')
            ->where('announcement.public_id', $pinned->public_id)
            ->where('can.manage', false));

    $this->actingAs($warga)->get(route('pengumuman.show', $scheduled))->assertNotFound();
    $this->actingAs($warga)->get(route('pengumuman.show', $expired))->assertNotFound();

    // Sekretaris tetap dapat melihat pengumuman terjadwal.
    $this->actingAs($sekretaris)
        ->get(route('pengumuman.show', $scheduled))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcement.status', 'terjadwal')
            ->where('can.manage', true));

    // Hapus pengumuman menghapus file gambar privat & mencatat audit.
    $oldPath = $pinned->image_path;
    $this->actingAs($sekretaris)
        ->delete(route('pengurus.pengumuman.destroy', $pinned))
        ->assertRedirect(route('pengurus.pengumuman.index'));

    Storage::disk('local')->assertMissing($oldPath);
    expect(AuditLog::query()->where('action', 'announcement.created')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'announcement.deleted')->exists())->toBeTrue();
});

test('rsvp kegiatan per KK dibatasi jumlah anggota aktif dan ditolak setelah kegiatan dimulai', function (): void {
    [$ketua] = makeInfoHouseholdUser('ketua.event', 'Ketua RT', Role::Ketua);
    [$warga, $household] = makeInfoHouseholdUser('warga.event', 'Budi Santoso', Role::Warga);

    // Tambah 1 anggota aktif (total 2 aktif) dan 1 anggota pindah (tidak dihitung).
    Resident::factory()->create([
        'household_id' => $household->id,
        'full_name' => 'Siti Santoso',
        'family_relationship' => FamilyRelationship::Istri,
        'status' => ResidentStatus::Aktif,
    ]);
    Resident::factory()->create([
        'household_id' => $household->id,
        'full_name' => 'Anak Pindah',
        'family_relationship' => FamilyRelationship::Anak,
        'status' => ResidentStatus::Pindah,
    ]);

    $startsAt = CarbonImmutable::parse('2026-12-20 08:00:00', 'Asia/Makassar');
    $endsAt = CarbonImmutable::parse('2026-12-20 11:00:00', 'Asia/Makassar');

    Date::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Makassar'));

    $this->actingAs($ketua)
        ->post(route('pengurus.kegiatan.store'), [
            'title' => 'Gotong Royong Saluran Air',
            'description' => 'Membawa peralatan kebersihan.',
            'location' => 'Gang Mawar RT 66',
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
        ])
        ->assertRedirect(route('pengurus.kegiatan.index'));

    $event = Event::query()->where('title', 'Gotong Royong Saluran Air')->firstOrFail();

    // Halaman indeks & detail kegiatan untuk warga.
    $this->actingAs($warga)
        ->get(route('kegiatan.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Kegiatan/Index')
            ->has('events.data', 1)
            ->has('calendar_events', 1)
            ->where('filters.month', '2026-12'));

    $this->actingAs($warga)
        ->get(route('kegiatan.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Kegiatan/Show')
            ->where('max_headcount', 2)
            ->where('can.rsvp', true)
            ->where('can.view_recap', false));

    // Melebihi jumlah anggota aktif KK (3 > 2) ditolak.
    $this->actingAs($warga)
        ->put(route('kegiatan.rsvp', $event), [
            'attending' => true,
            'headcount' => 3,
        ])
        ->assertSessionHasErrors('headcount');

    // RSVP valid berhasil disimpan.
    $this->actingAs($warga)
        ->put(route('kegiatan.rsvp', $event), [
            'attending' => true,
            'headcount' => 2,
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    expect(EventRsvp::query()->where('event_id', $event->id)->where('household_id', $household->id)->first())
        ->attending->toBeTrue()
        ->headcount->toBe(2);

    // Pengurus melihat rekap kehadiran.
    $this->actingAs($ketua)
        ->get(route('pengurus.kegiatan.recap', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Informasi/KegiatanKehadiran')
            ->where('summary.attending_households', 1)
            ->where('summary.total_headcount', 2)
            ->has('rsvps', 1)
            ->where('rsvps.0.head_name', 'Budi Santoso'));

    // Ubah ke tidak hadir -> headcount dinormalisasi ke 0.
    $this->actingAs($warga)
        ->put(route('kegiatan.rsvp', $event), [
            'attending' => false,
            'headcount' => 2,
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    expect(EventRsvp::query()->where('event_id', $event->id)->where('household_id', $household->id)->first())
        ->attending->toBeFalse()
        ->headcount->toBe(0);

    // Setelah kegiatan dimulai, RSVP ditolak & can.rsvp menjadi false.
    Date::setTestNow($startsAt);

    $this->actingAs($warga)
        ->get(route('kegiatan.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('event.has_started', true)
            ->where('can.rsvp', false));

    $this->actingAs($warga)
        ->put(route('kegiatan.rsvp', $event), [
            'attending' => true,
            'headcount' => 1,
        ])
        ->assertSessionHasErrors('attending');

    Date::setTestNow();
});

test('kontak darurat dapat dikelola pengurus dan difilter warga dengan tautan aman', function (): void {
    [$sekretaris] = makeInfoHouseholdUser('sekretaris.kontak', 'Sekretaris RT', Role::Sekretaris);
    [$warga] = makeInfoHouseholdUser('warga.kontak', 'Warga Biasa', Role::Warga);

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kontak-darurat.store'), [
            'category' => 'puskesmas',
            'name' => 'Puskesmas Sangatta Utara',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Yos Sudarso',
            'sort_order' => 1,
        ])
        ->assertRedirect(route('pengurus.kontak-darurat.index'));

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kontak-darurat.store'), [
            'category' => 'damkar',
            'name' => 'Damkar Kutai Timur',
            'phone' => '113',
            'sort_order' => 2,
        ])
        ->assertRedirect(route('pengurus.kontak-darurat.index'));

    $this->actingAs($warga)
        ->get(route('kontak-darurat.index', ['category' => 'puskesmas']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('KontakDarurat/Index')
            ->where('filters.category', 'puskesmas')
            ->has('contacts', 1)
            ->where('contacts.0.name', 'Puskesmas Sangatta Utara')
            ->where('contacts.0.phone_href', 'tel:081234567890')
            ->where('contacts.0.whatsapp_href', 'https://wa.me/6281234567890'));

    $this->actingAs($warga)
        ->get(route('kontak-darurat.index', ['category' => 'damkar']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('contacts', 1)
            ->where('contacts.0.phone_href', 'tel:113')
            ->where('contacts.0.whatsapp_href', null));
});

test('statistik penduduk menghitung agregat aktif dan menyembunyikan sel kurang dari 3 tanpa daftar nama', function (): void {
    Date::setTestNow(CarbonImmutable::parse('2026-12-12 09:00:00', 'Asia/Makassar'));

    // 3 KK aktif tetap, 1 KK aktif pendatang, 1 KK pindah (tidak dihitung).
    [$viewer, $hh1] = makeInfoHouseholdUser('warga.stat1', 'Nama Rahasia Satu', Role::Warga, ResidencyStatus::Tetap);
    [, $hh2] = makeInfoHouseholdUser('warga.stat2', 'Nama Rahasia Dua', Role::Warga, ResidencyStatus::Tetap);
    [, $hh3] = makeInfoHouseholdUser('warga.stat3', 'Nama Rahasia Tiga', Role::Warga, ResidencyStatus::Tetap);
    [, $hhPendatang] = makeInfoHouseholdUser('warga.stat4', 'Nama Pendatang', Role::Warga, ResidencyStatus::Pendatang);
    makeInfoHouseholdUser('warga.stat5', 'Nama KK Pindah', Role::Warga, ResidencyStatus::Tetap, HouseholdStatus::Pindah);

    // Nonaktifkan resident di KK pindah agar realistis.
    Resident::query()->where('full_name', 'Nama KK Pindah')->update(['status' => ResidentStatus::Pindah->value]);

    // Total sejauh ini: 4 KK aktif (3 tetap, 1 pendatang), 4 jiwa aktif (semua L, lahir 1990 -> umur 36 -> bucket 26-40).
    // Tambahkan 2 perempuan (1 balita umur 3 tahun, 1 lansia umur 65 tahun) pada hh1.
    Resident::factory()->create([
        'household_id' => $hh1->id,
        'full_name' => 'Balita Rahasia',
        'family_relationship' => FamilyRelationship::Anak,
        'gender' => Gender::Perempuan,
        'birth_date' => CarbonImmutable::parse('2023-06-01'),
        'status' => ResidentStatus::Aktif,
    ]);
    Resident::factory()->create([
        'household_id' => $hh1->id,
        'full_name' => 'Lansia Rahasia',
        'family_relationship' => FamilyRelationship::OrangTua,
        'gender' => Gender::Perempuan,
        'birth_date' => CarbonImmutable::parse('1960-01-01'),
        'status' => ResidentStatus::Aktif,
    ]);

    // Total jiwa aktif: 6 (4 L, 2 P -> P disupresi "<3").
    // Tetap: 5 jiwa, Pendatang: 1 jiwa (disupresi "<3").
    // Umur: 0-5 = 1 (<3), 26-40 = 4 (4), 60+ = 1 (<3), lainnya 0 ("0").
    $response = $this->actingAs($viewer)->get(route('statistik.index'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Statistik/Index')
            ->where('statistics.total_households.count', 4)
            ->where('statistics.total_households.display', '4')
            ->where('statistics.total_residents.count', 6)
            ->where('statistics.total_residents.display', '6')
            ->where('statistics.gender.0.key', 'L')
            ->where('statistics.gender.0.count', 4)
            ->where('statistics.gender.0.display', '4')
            ->where('statistics.gender.1.key', 'P')
            ->where('statistics.gender.1.count', null)
            ->where('statistics.gender.1.display', '<3')
            ->where('statistics.gender.1.is_suppressed', true)
            ->where('statistics.residency.0.key', 'tetap')
            ->where('statistics.residency.0.count', 5)
            ->where('statistics.residency.1.key', 'pendatang')
            ->where('statistics.residency.1.count', null)
            ->where('statistics.residency.1.display', '<3')
            ->where('statistics.age_groups.0.key', '0-5')
            ->where('statistics.age_groups.0.count', null)
            ->where('statistics.age_groups.0.display', '<3')
            ->where('statistics.age_groups.1.key', '6-11')
            ->where('statistics.age_groups.1.count', 0)
            ->where('statistics.age_groups.1.display', '0')
            ->where('statistics.age_groups.4.key', '26-40')
            ->where('statistics.age_groups.4.count', 4)
            ->where('statistics.age_groups.6.key', '60+')
            ->where('statistics.age_groups.6.count', null)
            ->where('statistics.age_groups.6.display', '<3'));

    // Tidak boleh ada daftar nama warga di halaman statistik.
    $response->assertDontSee('Balita Rahasia');
    $response->assertDontSee('Lansia Rahasia');
    $response->assertDontSee('Nama Pendatang');

    Date::setTestNow();
});

test('ringkasan pengumuman di beranda memisahkan paragraf dan butir daftar serta mendekode entitas HTML', function () {
    $warga = userWithRole('warga');

    Announcement::query()->create([
        'title' => 'Kerja Bakti',
        'body_html' => '<p>Kumpul pukul 07.00 WITA.</p><ul><li>Bawa cangkul</li><li>Sapu &amp; karung</li></ul><p>Baris satu<br>baris dua</p>',
        'is_pinned' => false,
        'published_at' => Date::now()->subMinute(),
    ]);

    $this->actingAs($warga)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Beranda')
            ->where('announcements.data.0.excerpt', 'Kumpul pukul 07.00 WITA. Bawa cangkul Sapu & karung Baris satu baris dua'));
});

test('validasi pengumuman menolak is_pinned dan remove_image tidak valid dengan pesan bahasa Indonesia', function (): void {
    [$sekretaris] = makeInfoHouseholdUser('sekretaris.val', 'Sekretaris Val', Role::Sekretaris);

    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengumuman.store'), [
            'title' => 'Pengumuman Uji',
            'body_html' => '<p>Isi pengumuman uji.</p>',
            'is_pinned' => 'bukan-boolean',
        ])
        ->assertSessionHasErrors([
            'is_pinned' => 'Status semat pengumuman tidak valid.',
        ]);

    $announcement = Announcement::query()->create([
        'title' => 'Pengumuman Lama',
        'body_html' => '<p>Isi lama.</p>',
        'is_pinned' => false,
        'published_at' => Date::now()->subMinute(),
    ]);

    $this->actingAs($sekretaris)
        ->put(route('pengurus.pengumuman.update', $announcement), [
            'title' => 'Pengumuman Diubah',
            'body_html' => '<p>Isi baru.</p>',
            'is_pinned' => 'ya-tidak',
            'remove_image' => 'hapus',
        ])
        ->assertSessionHasErrors([
            'is_pinned' => 'Status semat pengumuman tidak valid.',
            'remove_image' => 'Pilihan hapus gambar tidak valid.',
        ]);
});
