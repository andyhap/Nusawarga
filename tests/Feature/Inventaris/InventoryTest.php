<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function createInventoryHouseholdActor(
    string $username,
    string $kkNumber,
    string $nik,
    string $headName,
    array $roles = [Role::Warga],
): User {
    $household = Household::query()->create([
        'kk_number' => $kkNumber,
        'address' => "Jl. Inventaris No. {$headName}",
        'rt' => '066',
        'rw' => '001',
        'village' => 'Sangatta Utara',
        'district' => 'Sangatta Utara',
        'regency' => 'Kutai Timur',
        'province' => 'Kalimantan Timur',
        'postal_code' => '75611',
        'residency_status' => ResidencyStatus::Tetap->value,
        'whatsapp_number' => '6281200001111',
        'registered_on' => '2026-01-01',
        'billing_start_month' => '2026-01-01',
        'status' => HouseholdStatus::Aktif->value,
    ]);

    Resident::query()->create([
        'household_id' => $household->id,
        'nik' => $nik,
        'full_name' => $headName,
        'birth_place' => 'Sangatta',
        'birth_date' => '1990-05-10',
        'gender' => Gender::LakiLaki->value,
        'religion' => Religion::Islam->value,
        'marital_status' => MaritalStatus::Kawin->value,
        'education' => 'SMA',
        'occupation' => 'Karyawan',
        'citizenship' => 'WNI',
        'blood_type' => 'O',
        'family_relationship' => FamilyRelationship::KepalaKeluarga->value,
        'father_name' => 'Bapak Dummy',
        'mother_name' => 'Ibu Dummy',
        'status' => ResidentStatus::Aktif->value,
    ]);

    $user = userWithRoles($roles, [
        'username' => $username,
        'household_id' => $household->id,
    ]);

    return $user;
}

function createInventoryItemFixture(array $overrides = []): InventoryItem
{
    return InventoryItem::query()->create(array_merge([
        'name' => 'Tenda Lipat RT',
        'description' => 'Tenda ukuran 3x3 meter untuk acara warga.',
        'total_units' => 4,
        'condition' => InventoryCondition::Baik->value,
        'is_active' => true,
    ], $overrides));
}

function inventoryDateOffset(int $days): string
{
    return CarbonImmutable::now('Asia/Makassar')->addDays($days)->toDateString();
}

it('allows sekretaris and ketua to manage inventory items and forbids warga and bendahara', function (): void {
    $sekretaris = createInventoryHouseholdActor('sekretaris.inv', '6408010101010001', '6408010101900001', 'Sekretaris Inv', [Role::Warga, Role::Sekretaris]);
    $ketua = createInventoryHouseholdActor('ketua.inv', '6408010101010002', '6408010101900002', 'Ketua Inv', [Role::Warga, Role::Ketua]);
    $warga = createInventoryHouseholdActor('warga.inv', '6408010101010003', '6408010101900003', 'Warga Inv', [Role::Warga]);
    $bendahara = createInventoryHouseholdActor('bendahara.inv', '6408010101010004', '6408010101900004', 'Bendahara Inv', [Role::Warga, Role::Bendahara]);

    // Warga & Bendahara ditolak 403
    $this->actingAs($warga)->get('/pengurus/inventaris')->assertForbidden();
    $this->actingAs($bendahara)->get('/pengurus/inventaris')->assertForbidden();
    $this->actingAs($warga)->post('/pengurus/inventaris', [
        'name' => 'Kursi Plastik',
        'total_units' => 20,
        'condition' => 'baik',
    ])->assertForbidden();
    $this->actingAs($bendahara)->post('/pengurus/inventaris', [
        'name' => 'Kursi Plastik',
        'total_units' => 20,
        'condition' => 'baik',
    ])->assertForbidden();

    // Sekretaris membuat barang
    $this->actingAs($sekretaris)
        ->post('/pengurus/inventaris', [
            'name' => 'Kursi Plastik',
            'description' => 'Kursi warna merah milik RT 66.',
            'total_units' => 30,
            'condition' => 'baik',
            'is_active' => true,
        ])
        ->assertRedirect('/pengurus/inventaris?tab=barang')
        ->assertSessionHas('success');

    $item = InventoryItem::query()->where('name', 'Kursi Plastik')->firstOrFail();
    expect($item->total_units)->toBe(30)
        ->and($item->condition)->toBe(InventoryCondition::Baik)
        ->and($item->is_active)->toBeTrue();

    expect(AuditLog::query()
        ->where('action', 'inventory_item.created')
        ->where('subject_id', (string) $item->id)
        ->exists())->toBeTrue();

    // Ketua mengubah barang dan menonaktifkan
    $this->actingAs($ketua)
        ->put("/pengurus/inventaris/{$item->public_id}", [
            'name' => 'Kursi Plastik RT',
            'description' => 'Sebagian perlu perawatan.',
            'total_units' => 28,
            'condition' => 'rusak_ringan',
            'is_active' => false,
        ])
        ->assertRedirect('/pengurus/inventaris?tab=barang');

    $item->refresh();
    expect($item->name)->toBe('Kursi Plastik RT')
        ->and($item->total_units)->toBe(28)
        ->and($item->condition)->toBe(InventoryCondition::RusakRingan)
        ->and($item->is_active)->toBeFalse();

    // Warga & Bendahara ditolak update
    $this->actingAs($warga)->put("/pengurus/inventaris/{$item->public_id}", [
        'name' => 'Hack',
        'total_units' => 1,
        'condition' => 'baik',
        'is_active' => true,
    ])->assertForbidden();

    // Warga tidak melihat barang nonaktif di katalog & mendapat 404 pada detail
    $this->actingAs($warga)
        ->get('/inventaris')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Inventaris/Index')
            ->has('items.data', 0)
            ->where('can.borrow', true)
        );

    $this->actingAs($warga)
        ->get("/inventaris/{$item->public_id}")
        ->assertNotFound();
});

it('prevents approving two overlapping loans that exceed total_units and validates availability on request', function (): void {
    $sekretaris = createInventoryHouseholdActor('sekretaris.bentrok', '6408010101010011', '6408010101900011', 'Sekretaris Bentrok', [Role::Warga, Role::Sekretaris]);
    $wargaA = createInventoryHouseholdActor('warga.a', '6408010101010012', '6408010101900012', 'Warga Satu', [Role::Warga]);
    $wargaB = createInventoryHouseholdActor('warga.b', '6408010101010013', '6408010101900013', 'Warga Dua', [Role::Warga]);

    $item = createInventoryItemFixture(['name' => 'Sound System', 'total_units' => 3]);

    $start = inventoryDateOffset(2);
    $end = inventoryDateOffset(4);

    // Dua pengajuan bersamaan yang masing-masing <= 3 unit, tetapi totalnya 2 + 2 = 4 > 3
    $this->actingAs($wargaA)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Acara syukuran keluarga A',
        ])
        ->assertRedirect('/inventaris?tab=peminjaman');

    $this->actingAs($wargaB)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 2,
            'start_date' => inventoryDateOffset(3),
            'end_date' => inventoryDateOffset(5),
            'purpose' => 'Acara arisan keluarga B',
        ])
        ->assertRedirect('/inventaris?tab=peminjaman');

    $loanA = InventoryLoan::query()->where('household_id', $wargaA->household_id)->firstOrFail();
    $loanB = InventoryLoan::query()->where('household_id', $wargaB->household_id)->firstOrFail();

    // Pengurus menyetujui pengajuan A -> sukses
    $this->actingAs($sekretaris)
        ->post("/pengurus/peminjaman/{$loanA->public_id}/setujui", [
            'decision_note' => 'Silakan diambil pagi hari.',
        ])
        ->assertRedirect('/pengurus/inventaris?tab=peminjaman');

    expect($loanA->fresh()->status)->toBe(InventoryLoanStatus::Disetujui);

    // Pengurus mencoba menyetujui pengajuan B yang beririsan -> ditolak karena stok tersisa 1 < 2
    $this->actingAs($sekretaris)
        ->post("/pengurus/peminjaman/{$loanB->public_id}/setujui")
        ->assertSessionHasErrors('quantity');

    expect($loanB->fresh()->status)->toBe(InventoryLoanStatus::Diajukan);

    // Pengajuan baru yang melebihi sisa 1 unit pada tanggal beririsan langsung ditolak saat diajukan
    $this->actingAs($wargaB)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Mencoba melebihi stok',
        ])
        ->assertSessionHasErrors('quantity');

    // Pengajuan 1 unit pada tanggal beririsan tetap diperbolehkan (2 + 1 = 3)
    $this->actingAs($wargaB)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 1,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Pinjam 1 unit saja',
        ])
        ->assertRedirect('/inventaris?tab=peminjaman');

    // Cek ketersediaan di halaman detail warga tidak membocorkan identitas peminjam
    $this->actingAs($wargaB)
        ->get("/inventaris/{$item->public_id}?start_date={$start}&end_date={$end}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Inventaris/Show')
            ->where('item.total_units', 3)
            ->where('item.booked_units', 2)
            ->where('item.available_units', 1)
            ->has('booked_schedules', 1)
            ->where('booked_schedules.0.quantity', 2)
            ->where('booked_schedules.0.status', 'disetujui')
            ->missing('booked_schedules.0.borrower')
            ->missing('booked_schedules.0.household_public_id')
        );
});

it('runs full loan lifecycle with in-app notification without WA and optional item condition update on return', function (): void {
    $ketua = createInventoryHouseholdActor('ketua.flow', '6408010101010021', '6408010101900021', 'Ketua Flow', [Role::Warga, Role::Ketua]);
    $warga = createInventoryHouseholdActor('warga.flow', '6408010101010022', '6408010101900022', 'Warga Flow', [Role::Warga]);
    $item = createInventoryItemFixture(['name' => 'Proyektor', 'total_units' => 1]);

    $start = inventoryDateOffset(1);
    $end = inventoryDateOffset(2);

    $this->actingAs($warga)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 1,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Rapat karang taruna',
        ])
        ->assertRedirect('/inventaris?tab=peminjaman');

    $loan = InventoryLoan::query()->firstOrFail();

    // Badge peminjaman_menunggu dan menu inventaris.kelola muncul untuk Ketua
    $this->actingAs($ketua)
        ->get('/pengurus/inventaris')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Inventaris/Index')
            ->where('counts.peminjaman_menunggu', 1)
            ->where('loans.data.0.public_id', $loan->public_id)
            ->where('loans.data.0.can.approve', true)
            ->where('loans.data.0.can.reject', true)
            ->where('loans.data.0.can.cancel', false)
            ->where('loans.data.0.can.mark_borrowed', false)
            ->where('loans.data.0.can.mark_returned', false)
            ->where('can.create_item', true)
        );

    // Tidak bisa langsung ditandai dipinjam sebelum disetujui
    $this->actingAs($ketua)
        ->post("/pengurus/peminjaman/{$loan->public_id}/dipinjam")
        ->assertSessionHasErrors('status');

    // Setujui -> kirim notifikasi in-app LoanDecided, tanpa WA
    $this->actingAs($ketua)
        ->post("/pengurus/peminjaman/{$loan->public_id}/setujui", [
            'decision_note' => 'Ambil di rumah sekretaris.',
        ])
        ->assertRedirect('/pengurus/inventaris?tab=peminjaman');

    expect($warga->notifications()->count())->toBe(1);
    $notification = $warga->notifications()->firstOrFail();
    expect($notification->data['kind'])->toBe('loan_decided')
        ->and($notification->data['status'])->toBe('disetujui')
        ->and(WhatsAppMessage::query()->count())->toBe(0);

    // Tandai dipinjam
    $this->actingAs($ketua)
        ->post("/pengurus/peminjaman/{$loan->public_id}/dipinjam")
        ->assertRedirect('/pengurus/inventaris?tab=peminjaman');

    $loan->refresh();
    expect($loan->status)->toBe(InventoryLoanStatus::Dipinjam)
        ->and($loan->borrowed_at)->not->toBeNull();

    // Warga tidak bisa membatalkan setelah status dipinjam
    $this->actingAs($warga)
        ->post("/peminjaman/{$loan->public_id}/batal")
        ->assertSessionHasErrors('status');

    // Pengurus tidak bisa membatalkan setelah status dipinjam
    $this->actingAs($ketua)
        ->post("/pengurus/peminjaman/{$loan->public_id}/batal")
        ->assertSessionHasErrors('status');

    // Tandai dikembalikan dengan kondisi memburuk + perbarui kondisi barang master
    $this->actingAs($ketua)
        ->post("/pengurus/peminjaman/{$loan->public_id}/dikembalikan", [
            'return_condition' => 'rusak_ringan',
            'return_note' => 'Kabel HDMI agak longgar.',
            'update_item_condition' => true,
        ])
        ->assertRedirect('/pengurus/inventaris?tab=peminjaman');

    $loan->refresh();
    $item->refresh();

    expect($loan->status)->toBe(InventoryLoanStatus::Dikembalikan)
        ->and($loan->returned_at)->not->toBeNull()
        ->and($loan->return_condition)->toBe(InventoryCondition::RusakRingan)
        ->and($loan->return_note)->toBe('Kabel HDMI agak longgar.')
        ->and($item->condition)->toBe(InventoryCondition::RusakRingan);

    // Setelah dikembalikan, stok kembali tersedia untuk tanggal yang sama
    $this->actingAs($warga)
        ->post('/peminjaman', [
            'item_public_id' => $item->public_id,
            'quantity' => 1,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Pinjam lagi setelah kembali',
        ])
        ->assertRedirect('/inventaris?tab=peminjaman');
});

it('handles resident and pengurus cancellations, rejection with mandatory reason, and 404 cross-household isolation', function (): void {
    $sekretaris = createInventoryHouseholdActor('sekretaris.cancel', '6408010101010031', '6408010101900031', 'Sekretaris Cancel', [Role::Warga, Role::Sekretaris]);
    $wargaA = createInventoryHouseholdActor('warga.cancel.a', '6408010101010032', '6408010101900032', 'Warga Cancel A', [Role::Warga]);
    $wargaB = createInventoryHouseholdActor('warga.cancel.b', '6408010101010033', '6408010101900033', 'Warga Cancel B', [Role::Warga]);
    $bendahara = createInventoryHouseholdActor('bendahara.cancel', '6408010101010034', '6408010101900034', 'Bendahara Cancel', [Role::Warga, Role::Bendahara]);

    $item = createInventoryItemFixture(['name' => 'Meja Lipat', 'total_units' => 2]);
    $start = inventoryDateOffset(3);
    $end = inventoryDateOffset(4);

    // 1. Warga A ajukan lalu batalkan saat masih diajukan
    $this->actingAs($wargaA)->post('/peminjaman', [
        'item_public_id' => $item->public_id,
        'quantity' => 1,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Acara 1',
    ])->assertRedirect('/inventaris?tab=peminjaman');

    $loan1 = InventoryLoan::query()->latest('id')->firstOrFail();

    // Warga B mencoba membatalkan pinjaman Warga A -> 404 (bukan 403)
    $this->actingAs($wargaB)
        ->post("/peminjaman/{$loan1->public_id}/batal")
        ->assertNotFound();

    // Warga A membatalkan sendiri
    $this->actingAs($wargaA)
        ->post("/peminjaman/{$loan1->public_id}/batal")
        ->assertRedirect('/inventaris?tab=peminjaman');
    expect($loan1->fresh()->status)->toBe(InventoryLoanStatus::Dibatalkan);

    // 2. Warga A ajukan -> disetujui -> Warga A batalkan saat disetujui
    $this->actingAs($wargaA)->post('/peminjaman', [
        'item_public_id' => $item->public_id,
        'quantity' => 2,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Acara 2',
    ])->assertRedirect('/inventaris?tab=peminjaman');

    $loan2 = InventoryLoan::query()->latest('id')->firstOrFail();
    $this->actingAs($sekretaris)->post("/pengurus/peminjaman/{$loan2->public_id}/setujui")->assertRedirect();
    $this->actingAs($wargaA)->post("/peminjaman/{$loan2->public_id}/batal")->assertRedirect();
    expect($loan2->fresh()->status)->toBe(InventoryLoanStatus::Dibatalkan);

    // 3. Warga A ajukan -> disetujui -> Pengurus membatalkan yang disetujui -> notifikasi dikirim
    $this->actingAs($wargaA)->post('/peminjaman', [
        'item_public_id' => $item->public_id,
        'quantity' => 2,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Acara 3',
    ])->assertRedirect('/inventaris?tab=peminjaman');

    $loan3 = InventoryLoan::query()->latest('id')->firstOrFail();
    $this->actingAs($sekretaris)->post("/pengurus/peminjaman/{$loan3->public_id}/setujui")->assertRedirect();
    $notifBeforeCancel = $wargaA->notifications()->count();

    $this->actingAs($sekretaris)->post("/pengurus/peminjaman/{$loan3->public_id}/batal", [
        'decision_note' => 'Barang dipakai kegiatan kerja bakti RT.',
    ])->assertRedirect();

    expect($loan3->fresh()->status)->toBe(InventoryLoanStatus::Dibatalkan)
        ->and($wargaA->notifications()->count())->toBe($notifBeforeCancel + 1);

    // 4. Penolakan wajib alasan & Bendahara/Warga dilarang memutuskan
    $this->actingAs($wargaA)->post('/peminjaman', [
        'item_public_id' => $item->public_id,
        'quantity' => 1,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Acara 4',
    ])->assertRedirect('/inventaris?tab=peminjaman');

    $loan4 = InventoryLoan::query()->latest('id')->firstOrFail();

    $this->actingAs($wargaB)->post("/pengurus/peminjaman/{$loan4->public_id}/setujui")->assertForbidden();
    $this->actingAs($bendahara)->post("/pengurus/peminjaman/{$loan4->public_id}/setujui")->assertForbidden();
    $this->actingAs($bendahara)->post("/pengurus/peminjaman/{$loan4->public_id}/tolak", ['decision_note' => 'Tidak boleh'])->assertForbidden();

    // Tolak tanpa alasan -> 422
    $this->actingAs($sekretaris)
        ->post("/pengurus/peminjaman/{$loan4->public_id}/tolak", ['decision_note' => ''])
        ->assertSessionHasErrors('decision_note');

    // Tolak dengan alasan -> sukses + notifikasi
    $notifBeforeReject = $wargaA->notifications()->count();
    $this->actingAs($sekretaris)
        ->post("/pengurus/peminjaman/{$loan4->public_id}/tolak", ['decision_note' => 'Sedang dalam perawatan rutin.'])
        ->assertRedirect('/pengurus/inventaris?tab=peminjaman');

    expect($loan4->fresh()->status)->toBe(InventoryLoanStatus::Ditolak)
        ->and($loan4->fresh()->decision_note)->toBe('Sedang dalam perawatan rutin.')
        ->and($wargaA->notifications()->count())->toBe($notifBeforeReject + 1);
});
