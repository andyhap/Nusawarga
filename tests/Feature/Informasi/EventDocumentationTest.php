<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventDocumentation;
use App\Domain\Informasi\Models\EventDocumentationPhoto;
use App\Domain\Shared\Audit\AuditLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function makePastEvent(string $title = 'Kerja Bakti RT 66'): Event
{
    return Event::query()->create([
        'title' => $title,
        'description' => 'Membersihkan saluran air lingkungan.',
        'location' => 'Lapangan RT 66',
        'starts_at' => Date::now()->subDays(2),
        'ends_at' => Date::now()->subDays(2)->addHours(3),
    ]);
}

function makeUpcomingEvent(string $title = 'Rapat Warga Bulanan'): Event
{
    return Event::query()->create([
        'title' => $title,
        'description' => 'Pembahasan kegiatan bulan depan.',
        'location' => 'Balai RT 66',
        'starts_at' => Date::now()->addDays(2),
        'ends_at' => Date::now()->addDays(2)->addHours(2),
    ]);
}

test('hanya sekretaris dan ketua yang dapat mengunggah dokumentasi kegiatan', function (string $roleName, bool $allowed): void {
    Storage::fake('local');

    $role = Role::from($roleName);
    $user = userWithRole($role, ['username' => "doc.role.{$roleName}"]);
    $event = makePastEvent();

    $response = $this->actingAs($user)->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
        'notes' => 'Kegiatan berjalan lancar bersama warga.',
        'photos' => [UploadedFile::fake()->image('kegiatan-1.jpg', 800, 600)],
    ]);

    if ($allowed) {
        $response->assertRedirect(route('kegiatan.show', $event));
        expect(EventDocumentation::query()->where('event_id', $event->id)->exists())->toBeTrue();
    } else {
        $response->assertForbidden();
        expect(EventDocumentation::query()->where('event_id', $event->id)->exists())->toBeFalse();
    }
})->with([
    'warga' => ['warga', false],
    'sekretaris' => ['sekretaris', true],
    'bendahara' => ['bendahara', false],
    'ketua' => ['ketua', true],
]);

test('tamu tidak dapat mengunggah atau mengakses foto dokumentasi kegiatan', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris, ['username' => 'doc.sek.guest']);
    $event = makePastEvent();

    $this->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
        'notes' => 'Catatan tamu.',
    ])->assertRedirect(route('login'));

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Dokumentasi resmi.',
            'photos' => [UploadedFile::fake()->image('foto.jpg', 640, 480)],
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    $photo = EventDocumentationPhoto::query()->firstOrFail();

    auth()->logout();

    $this->get($photo->url())->assertRedirect(route('login'));
});

test('unggah dokumentasi ditolak untuk kegiatan yang belum selesai', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris, ['username' => 'doc.sek.upcoming']);
    $upcomingEvent = makeUpcomingEvent();

    $ongoingEvent = Event::query()->create([
        'title' => 'Senam Pagi Berlangsung',
        'location' => 'Lapangan RT 66',
        'starts_at' => Date::now()->subHour(),
        'ends_at' => Date::now()->addHour(),
    ]);

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $upcomingEvent), [
            'notes' => 'Belum selesai.',
            'photos' => [UploadedFile::fake()->image('awal.jpg', 600, 400)],
        ])
        ->assertSessionHasErrors('event');

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $ongoingEvent), [
            'notes' => 'Masih berlangsung.',
        ])
        ->assertSessionHasErrors('event');

    expect(EventDocumentation::query()->count())->toBe(0);

    $this->actingAs($sekretaris)
        ->get(route('kegiatan.show', $upcomingEvent))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Kegiatan/Show')
            ->where('event.has_ended', false)
            ->where('documentation', null)
            ->where('can.manage_documentation', false),
        );
});

test('sekretaris mengunggah dokumentasi kegiatan yang sudah lewat, foto di-resize, dan semua peran dapat melihatnya', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris, ['username' => 'doc.sek.upload']);
    $warga = userWithRole(Role::Warga, ['username' => 'doc.warga.view']);
    $bendahara = userWithRole(Role::Bendahara, ['username' => 'doc.bend.view']);
    $ketua = userWithRole(Role::Ketua, ['username' => 'doc.ketua.view']);
    $event = makePastEvent('Kerja Bakti Saluran Air');

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Dihadiri 25 KK, saluran air utama sudah bersih.',
            'photos' => [
                UploadedFile::fake()->image('besar.jpg', 2400, 1800),
                UploadedFile::fake()->image('kecil.png', 800, 600),
            ],
        ])
        ->assertRedirect(route('kegiatan.show', $event))
        ->assertSessionHas('success');

    $documentation = EventDocumentation::query()
        ->where('event_id', $event->id)
        ->with('photos')
        ->firstOrFail();

    expect($documentation->notes)->toBe('Dihadiri 25 KK, saluran air utama sudah bersih.');
    expect($documentation->photos)->toHaveCount(2);

    $resizedPhoto = $documentation->photos->first();
    expect($resizedPhoto)->not->toBeNull();
    expect($resizedPhoto->width)->toBeLessThanOrEqual(1600);
    expect($resizedPhoto->height)->toBeLessThanOrEqual(1600);
    expect($resizedPhoto->path)->toStartWith('dokumentasi/');
    Storage::disk('local')->assertExists($resizedPhoto->path);

    expect(AuditLog::query()->where('action', 'event_documentation.created')->exists())->toBeTrue();

    // Semua peran dapat melihat galeri di Kegiatan/Show sesuai kontrak pages.md
    $this->actingAs($warga)
        ->get(route('kegiatan.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Kegiatan/Show')
            ->where('event.public_id', $event->public_id)
            ->where('event.has_ended', true)
            ->where('documentation.public_id', $documentation->public_id)
            ->where('documentation.notes', 'Dihadiri 25 KK, saluran air utama sudah bersih.')
            ->has('documentation.photos', 2, fn (Assert $photo) => $photo
                ->where('public_id', $resizedPhoto->public_id)
                ->where('url', $resizedPhoto->url())
                ->where('original_name', 'besar.jpg')
                ->where('width', $resizedPhoto->width)
                ->where('height', $resizedPhoto->height),
            )
            ->where('upload_rules.max_files', 10)
            ->where('upload_rules.max_kb', 5120)
            ->where('can.manage_documentation', false),
        );

    // Bendahara melihat dokumentasi namun can.manage_documentation = false
    $this->actingAs($bendahara)
        ->get(route('kegiatan.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.manage_documentation', false),
        );

    // Ketua melihat can.manage_documentation = true
    $this->actingAs($ketua)
        ->get(route('kegiatan.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.manage_documentation', true),
        );

    // Warga dapat mengakses file foto lewat route berotorisasi /files/dokumentasi/{public_id}
    $fileResponse = $this->actingAs($warga)->get($resizedPhoto->url());
    $fileResponse->assertOk();
    $fileResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $fileResponse->headers->get('Cache-Control'))->toContain('private');
    expect((string) $fileResponse->headers->get('Cache-Control'))->toContain('no-store');
});

test('pengurus dapat memperbarui catatan, menambah foto, dan menghapus foto dokumentasi tertentu', function (): void {
    Storage::fake('local');

    $ketua = userWithRole(Role::Ketua, ['username' => 'doc.ketua.update']);
    $event = makePastEvent();

    $this->actingAs($ketua)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Catatan awal.',
            'photos' => [
                UploadedFile::fake()->image('foto-1.jpg', 800, 600),
                UploadedFile::fake()->image('foto-2.jpg', 800, 600),
            ],
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    $documentation = EventDocumentation::query()->where('event_id', $event->id)->with('photos')->firstOrFail();
    $photoToRemove = $documentation->photos->firstOrFail();
    $removedPath = $photoToRemove->path;

    $this->actingAs($ketua)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Catatan diperbarui setelah rekap.',
            'remove_photo_ids' => [$photoToRemove->public_id],
            'photos' => [
                UploadedFile::fake()->image('foto-3.webp', 800, 600),
            ],
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    $documentation->refresh()->load('photos');
    expect($documentation->notes)->toBe('Catatan diperbarui setelah rekap.');
    expect($documentation->photos)->toHaveCount(2);
    expect($documentation->photos->pluck('public_id')->all())->not->toContain($photoToRemove->public_id);

    Storage::disk('local')->assertMissing($removedPath);
    expect(AuditLog::query()->where('action', 'event_documentation.updated')->exists())->toBeTrue();
});

test('validasi batas maksimal 10 foto, tipe file, dan dokumentasi kosong ditegakkan', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris, ['username' => 'doc.sek.limits']);
    $event = makePastEvent();

    // Kosong (tanpa catatan dan tanpa foto) ditolak
    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => '   ',
        ])
        ->assertSessionHasErrors('notes');

    // Tipe file bukan gambar ditolak
    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Ada PDF.',
            'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
        ])
        ->assertSessionHasErrors('photos.0');

    // Lebih dari 10 foto sekaligus ditolak
    $elevenPhotos = [];
    for ($i = 1; $i <= 11; $i++) {
        $elevenPhotos[] = UploadedFile::fake()->image("foto-{$i}.jpg", 400, 300);
    }

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Terlalu banyak foto.',
            'photos' => $elevenPhotos,
        ])
        ->assertSessionHasErrors('photos');

    // Unggah 8 foto berhasil, lalu tambah 3 foto lagi (total 11 > 10) ditolak
    $eightPhotos = [];
    for ($i = 1; $i <= 8; $i++) {
        $eightPhotos[] = UploadedFile::fake()->image("batch1-{$i}.jpg", 400, 300);
    }

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Batch 1.',
            'photos' => $eightPhotos,
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    $threeMorePhotos = [
        UploadedFile::fake()->image('batch2-1.jpg', 400, 300),
        UploadedFile::fake()->image('batch2-2.jpg', 400, 300),
        UploadedFile::fake()->image('batch2-3.jpg', 400, 300),
    ];

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Batch 2 melebihi batas.',
            'photos' => $threeMorePhotos,
        ])
        ->assertSessionHasErrors('photos');

    expect(EventDocumentationPhoto::query()->count())->toBe(8);
});

test('menghapus kegiatan juga menghapus file foto dokumentasi privat', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris, ['username' => 'doc.sek.delete']);
    $event = makePastEvent();

    $this->actingAs($sekretaris)
        ->post(route('pengurus.kegiatan.dokumentasi.store', $event), [
            'notes' => 'Akan dihapus bersama kegiatan.',
            'photos' => [UploadedFile::fake()->image('hapus.jpg', 600, 400)],
        ])
        ->assertRedirect(route('kegiatan.show', $event));

    $photoPath = EventDocumentationPhoto::query()->firstOrFail()->path;
    Storage::disk('local')->assertExists($photoPath);

    $this->actingAs($sekretaris)
        ->delete(route('pengurus.kegiatan.destroy', $event))
        ->assertRedirect(route('pengurus.kegiatan.index'));

    expect(EventDocumentation::query()->count())->toBe(0);
    expect(EventDocumentationPhoto::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($photoPath);
});
