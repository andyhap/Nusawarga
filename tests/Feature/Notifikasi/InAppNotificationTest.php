<?php

use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\SaveDocumentTemplate;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('notifikasi in-app dikirim ke warga dan pengurus sesuai status, serta badge counts diperbarui', function () {
    Queue::fake();

    $household = Household::factory()->create(['whatsapp_number' => '628123450001']);
    $resident = Resident::factory()->create([
        'household_id' => $household->getKey(),
        'full_name' => 'Siti Aminah Dummy',
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
        'status' => ResidentStatus::Aktif,
    ]);
    $warga = User::factory()->warga()->create(['household_id' => $household->getKey()]);
    $otherWarga = User::factory()->warga()->create();
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();

    $type = app(CreateDocumentType::class)->execute([
        'code' => 'KET',
        'name' => 'Surat Pengantar RT',
        'description' => 'Surat pengantar.',
        'attachment_policy' => AttachmentPolicy::None,
        'is_active' => true,
    ], $sekretaris);

    app(SaveDocumentTemplate::class)->execute(
        $type,
        '<p>Menerangkan {{nama}}.</p>',
        $sekretaris,
    );
    $type->refresh();

    // 1. Warga mengajukan surat -> Sekretaris menerima DocumentRequestAwaitingAction
    $request = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Pembuatan SKCK');

    expect($sekretaris->unreadNotifications()->count())->toBe(1)
        ->and($ketua->unreadNotifications()->count())->toBe(0)
        ->and($warga->unreadNotifications()->count())->toBe(0);

    // 2. Sekretaris memverifikasi -> Ketua menerima awaiting action, warga menerima status changed
    app(VerifyDocumentRequest::class)->handle($sekretaris, $request);

    expect($ketua->unreadNotifications()->count())->toBe(1)
        ->and($warga->unreadNotifications()->count())->toBe(1);

    // 3. Ketua menyetujui -> Sekretaris menerima awaiting action (siap cetak), warga menerima status changed
    $request->refresh();
    app(ApproveDocumentRequest::class)->handle($ketua, $request);

    expect($sekretaris->unreadNotifications()->count())->toBe(2)
        ->and($warga->unreadNotifications()->count())->toBe(2);

    // Kontrak Akun/Notifikasi + counts.notifikasi_belum_dibaca
    $this->actingAs($warga)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Akun/Notifikasi')
            ->where('counts.notifikasi_belum_dibaca', 2)
            ->where('unread_count', 2)
            ->where('can.mark_all_read', true)
            ->has('notifications.data', 2)
            ->where('notifications.data.0.related_public_id', $request->public_id)
            ->where('notifications.data.0.is_read', false)
        );

    /** @var DatabaseNotification $firstNotification */
    $firstNotification = $warga->unreadNotifications()->firstOrFail();

    // Akun lain tidak boleh menandai notifikasi milik warga lain -> 404
    $this->actingAs($otherWarga)
        ->post(route('notifications.read', ['notification' => $firstNotification->id]))
        ->assertNotFound();

    // Warga menandai satu notifikasi dibaca
    $this->actingAs($warga)
        ->post(route('notifications.read', ['notification' => $firstNotification->id]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($warga->unreadNotifications()->count())->toBe(1);

    // Warga menandai semua notifikasi dibaca
    $this->actingAs($warga)
        ->post(route('notifications.read-all'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($warga->unreadNotifications()->count())->toBe(0)
        ->and($sekretaris->unreadNotifications()->count())->toBe(2);

    $this->actingAs($warga)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Akun/Notifikasi')
            ->where('counts.notifikasi_belum_dibaca', 0)
            ->where('unread_count', 0)
            ->where('can.mark_all_read', false)
        );
});

test('perintah cleanup menghapus notifikasi berumur lebih dari 180 hari dan mempertahankan yang baru', function () {
    $user = User::factory()->warga()->create();

    $oldId = (string) Str::uuid();
    $recentId = (string) Str::uuid();

    DB::table('notifications')->insert([
        [
            'id' => $oldId,
            'type' => 'App\\Domain\\Notifikasi\\Notifications\\DocumentRequestStatusChangedNotification',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => json_encode(['title' => 'Lama', 'body' => 'Sudah kedaluwarsa'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => Date::now()->subDays(181),
            'updated_at' => Date::now()->subDays(181),
        ],
        [
            'id' => $recentId,
            'type' => 'App\\Domain\\Notifikasi\\Notifications\\DocumentRequestStatusChangedNotification',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => json_encode(['title' => 'Baru', 'body' => 'Masih berlaku'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => Date::now()->subDays(30),
            'updated_at' => Date::now()->subDays(30),
        ],
    ]);

    $this->artisan('nusawarga:notifications:cleanup')
        ->assertSuccessful();

    expect(DB::table('notifications')->where('id', $oldId)->exists())->toBeFalse()
        ->and(DB::table('notifications')->where('id', $recentId)->exists())->toBeTrue();
});
