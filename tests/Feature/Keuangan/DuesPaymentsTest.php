<?php

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentMethod;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesPaymentBatch;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function createBillableHousehold(
    string $headName = 'Budi Santoso',
    string $kkNumber = '6408040101902001',
    string $billingStartMonth = '2026-10-01',
    HouseholdStatus $status = HouseholdStatus::Aktif,
): Household {
    $household = Household::factory()->create([
        'kk_number' => $kkNumber,
        'address' => 'Jl. Yos Sudarso Gang 3',
        'billing_start_month' => $billingStartMonth,
        'status' => $status,
    ]);

    Resident::factory()->create([
        'household_id' => $household->id,
        'full_name' => $headName,
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
    ]);

    return $household;
}

function createDuesTypeWithApprovedRate(
    string $name,
    int $amount,
    string $effectiveFrom,
    User $bendahara,
    User $ketua,
): DuesType {
    $type = DuesType::query()->create([
        'name' => $name,
        'is_active' => true,
    ]);

    DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => $amount,
        'effective_from' => $effectiveFrom,
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);

    return $type;
}

test('warga dan sekretaris ditolak mengakses route pembayaran iuran, ketua hanya bisa melihat riwayat', function () {
    $bendahara = userWithRole('bendahara');
    $ketua = userWithRole('ketua');
    $household = createBillableHousehold();
    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);

    $batch = DuesPaymentBatch::query()->create([
        'household_id' => $household->id,
        'paid_on' => '2026-12-05',
        'method' => DuesPaymentMethod::Tunai->value,
        'total_amount' => 20000,
        'recorded_by' => $bendahara->id,
    ]);

    $payment = DuesPayment::query()->create([
        'batch_id' => $batch->id,
        'household_id' => $household->id,
        'dues_type_id' => $type->id,
        'period_month' => '2026-12-01',
        'amount' => 20000,
        'kind' => DuesPaymentKind::Bayar->value,
        'status' => DuesPaymentStatus::Aktif->value,
        'recorded_by' => $bendahara->id,
    ]);

    foreach (['warga', 'sekretaris'] as $role) {
        asRole($role);

        $this->get(route('pengurus.iuran.pembayaran.index'))->assertForbidden();
        $this->post(route('pengurus.iuran.pembayaran.store'), [
            'household_public_id' => $household->public_id,
            'paid_on' => '2026-12-10',
            'method' => 'tunai',
            'kind' => 'bayar',
            'items' => [
                ['dues_type_public_id' => $type->public_id, 'period_month' => '2027-01'],
            ],
        ])->assertForbidden();
        $this->post(route('pengurus.iuran.pembayaran.void', $payment), [
            'void_reason' => 'Coba batal',
        ])->assertForbidden();
    }

    // Ketua hanya boleh melihat riwayat, tidak boleh catat atau batalkan
    $this->actingAs($ketua);

    $this->get(route('pengurus.iuran.pembayaran.index'))->assertOk();
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-10',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2027-01'],
        ],
    ])->assertForbidden();
    $this->post(route('pengurus.iuran.pembayaran.void', $payment), [
        'void_reason' => 'Ketua tidak boleh void',
    ])->assertForbidden();
});

test('bendahara mencatat pembayaran multi-bulan dan multi-jenis dengan snapshot tarif dan satu entri kas per jenis', function () {
    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createBillableHousehold('Slamet Riyadi', '6408040101902002', '2026-10-01');

    $kebersihan = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);
    // Tarif naik mulai Desember 2026
    DuesRate::query()->create([
        'dues_type_id' => $kebersihan->id,
        'amount' => 25000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);

    $keamanan = createDuesTypeWithApprovedRate('Iuran Keamanan', 15000, '2026-01-01', $bendahara, $ketua);

    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'transfer',
        'kind' => 'bayar',
        'note' => 'Bayar rapel Nov-Des',
        'items' => [
            ['dues_type_public_id' => $kebersihan->public_id, 'period_month' => '2026-11'],
            ['dues_type_public_id' => $kebersihan->public_id, 'period_month' => '2026-12'],
            ['dues_type_public_id' => $keamanan->public_id, 'period_month' => '2026-12'],
        ],
    ])
        ->assertRedirect(route('pengurus.iuran.pembayaran.index', ['household' => $household->public_id]))
        ->assertSessionHas('success');

    $batch = DuesPaymentBatch::query()->with(['payments', 'cashEntries'])->first();
    expect($batch)->not->toBeNull()
        ->and($batch->total_amount)->toBe(60000)
        ->and($batch->method)->toBe(DuesPaymentMethod::Transfer)
        ->and($batch->is_self_household)->toBeFalse()
        ->and($batch->payments)->toHaveCount(3)
        ->and($batch->cashEntries)->toHaveCount(2);

    $novKebersihan = $batch->payments->firstWhere(
        fn (DuesPayment $p): bool => $p->dues_type_id === $kebersihan->id && $p->periodMonthString() === '2026-11',
    );
    $desKebersihan = $batch->payments->firstWhere(
        fn (DuesPayment $p): bool => $p->dues_type_id === $kebersihan->id && $p->periodMonthString() === '2026-12',
    );
    $desKeamanan = $batch->payments->firstWhere(
        fn (DuesPayment $p): bool => $p->dues_type_id === $keamanan->id && $p->periodMonthString() === '2026-12',
    );

    expect($novKebersihan?->amount)->toBe(20000)
        ->and($desKebersihan?->amount)->toBe(25000)
        ->and($desKeamanan?->amount)->toBe(15000);

    $cashKebersihan = $batch->cashEntries->firstWhere('dues_type_id', $kebersihan->id);
    $cashKeamanan = $batch->cashEntries->firstWhere('dues_type_id', $keamanan->id);

    expect($cashKebersihan?->amount)->toBe(45000)
        ->and($cashKebersihan?->direction)->toBe(CashDirection::Masuk)
        ->and($cashKebersihan?->source)->toBe(CashEntrySource::Iuran)
        ->and($cashKeamanan?->amount)->toBe(15000);

    expect(AuditLog::query()->where('action', 'dues_payment.recorded')->where('actor_user_id', $bendahara->id)->exists())->toBeTrue();
});

test('pembayaran ganda ditolak dengan pesan menyebut bulan dan seluruh transaksi dibatalkan', function () {
    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createBillableHousehold('Siti Aminah', '6408040101902003', '2026-10-01');
    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);

    // Bayar 2026-12 dulu
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-10',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ])->assertSessionHas('success');

    // Coba bayar 2026-12 (ganda) + 2027-01 (belum lunas) sekaligus
    $response = $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2027-01'],
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ]);

    $response->assertSessionHasErrors('items');
    $errorMessage = session('errors')->first('items');
    expect($errorMessage)->toContain('2026-12');

    // Seluruh transaksi gagal — 2027-01 tidak ikut tersimpan
    expect(DuesPaymentBatch::query()->count())->toBe(1)
        ->and(DuesPayment::query()->count())->toBe(1)
        ->and(CashEntry::query()->count())->toBe(1);

    // Partial unique index juga menolak insert langsung di DB
    $batchId = DuesPaymentBatch::query()->value('id');
    expect(fn () => DB::table('dues_payments')->insert([
        'public_id' => (string) Str::ulid(),
        'batch_id' => $batchId,
        'household_id' => $household->id,
        'dues_type_id' => $type->id,
        'period_month' => '2026-12-01',
        'amount' => 20000,
        'kind' => 'bayar',
        'status' => 'aktif',
        'recorded_by' => $bendahara->id,
    ]))->toThrow(QueryException::class);
});

test('keringanan bernominal 0 dengan catatan wajib dan tidak membuat entri kas', function () {
    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createBillableHousehold('Pak RT Tetangga', '6408040101902004', '2026-10-01');
    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);

    // Keringanan tanpa catatan ditolak
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'keringanan',
        'note' => '',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ])->assertSessionHasErrors('note');

    // Keringanan dengan catatan berhasil tanpa entri kas
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'keringanan',
        'note' => 'Keringanan warga lansia kurang mampu',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ])->assertSessionHas('success');

    $payment = DuesPayment::query()->first();
    expect($payment)->not->toBeNull()
        ->and($payment->kind)->toBe(DuesPaymentKind::Keringanan)
        ->and($payment->amount)->toBe(0)
        ->and($payment->note)->toBe('Keringanan warga lansia kurang mampu')
        ->and(CashEntry::query()->count())->toBe(0);

    // CHECK constraint DB menolak keringanan dengan amount > 0
    $batchId = DuesPaymentBatch::query()->value('id');
    expect(fn () => DB::table('dues_payments')->insert([
        'public_id' => (string) Str::ulid(),
        'batch_id' => $batchId,
        'household_id' => $household->id,
        'dues_type_id' => $type->id,
        'period_month' => '2027-01-01',
        'amount' => 10000,
        'kind' => 'keringanan',
        'note' => 'Salah nominal',
        'status' => 'aktif',
        'recorded_by' => $bendahara->id,
    ]))->toThrow(QueryException::class);
});

test('void pembayaran membuat entri pembalik bertanggal hari ini, menjaga entri asli, dan mendukung pengganti dalam satu transaksi', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 11, 0, 0, 'Asia/Makassar'));

    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createBillableHousehold('Ahmad Yani', '6408040101902005', '2026-10-01');
    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);

    // Catat 2 bulan dalam 1 batch (2026-11 dan 2026-12)
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-05',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-11'],
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ])->assertSessionHas('success');

    /** @var DuesPayment $novPayment */
    $novPayment = DuesPayment::query()->whereDate('period_month', '2026-11-01')->firstOrFail();
    /** @var DuesPayment $desPayment */
    $desPayment = DuesPayment::query()->whereDate('period_month', '2026-12-01')->firstOrFail();

    // Void tanpa alasan ditolak
    $this->post(route('pengurus.iuran.pembayaran.void', $novPayment), [
        'void_reason' => '',
    ])->assertSessionHasErrors('void_reason');

    // Void 2026-11 tanpa pengganti
    $this->post(route('pengurus.iuran.pembayaran.void', $novPayment), [
        'void_reason' => 'Salah pilih KK saat pencatatan',
    ])
        ->assertRedirect(route('pengurus.iuran.pembayaran.index'))
        ->assertSessionHas('success');

    $novPayment->refresh();
    expect($novPayment->status)->toBe(DuesPaymentStatus::Dibatalkan)
        ->and($novPayment->voided_by)->toBe($bendahara->id)
        ->and($novPayment->void_reason)->toBe('Salah pilih KK saat pencatatan');

    $reversalNov = CashEntry::query()->where('voided_dues_payment_id', $novPayment->id)->first();
    expect($reversalNov)->not->toBeNull()
        ->and($reversalNov->source)->toBe(CashEntrySource::Pembalik)
        ->and($reversalNov->direction)->toBe(CashDirection::Keluar)
        ->and($reversalNov->amount)->toBe(20000)
        ->and($reversalNov->entry_date->toDateString())->toBe('2026-12-12')
        ->and($reversalNov->dues_type_id)->toBe($type->id);

    // Void ulang entri yang sudah dibatalkan ditolak
    $this->post(route('pengurus.iuran.pembayaran.void', $novPayment), [
        'void_reason' => 'Dobel void',
    ])->assertSessionHasErrors('status');

    // Void 2026-12 dari batch yang sama SEKALIGUS catat pengganti (keringanan)
    $this->post(route('pengurus.iuran.pembayaran.void', $desPayment), [
        'void_reason' => 'Seharusnya keringanan bukan bayar tunai',
        'replacement' => [
            'paid_on' => '2026-12-12',
            'method' => 'tunai',
            'kind' => 'keringanan',
            'note' => 'Keringanan sesuai keputusan rapat RT',
        ],
    ])
        ->assertRedirect(route('pengurus.iuran.pembayaran.index'))
        ->assertSessionHas('success');

    $desPayment->refresh();
    expect($desPayment->status)->toBe(DuesPaymentStatus::Dibatalkan);

    $replacement = DuesPayment::query()->where('replaces_payment_id', $desPayment->id)->first();
    expect($replacement)->not->toBeNull()
        ->and($replacement->status)->toBe(DuesPaymentStatus::Aktif)
        ->and($replacement->kind)->toBe(DuesPaymentKind::Keringanan)
        ->and($replacement->amount)->toBe(0)
        ->and($replacement->periodMonthString())->toBe('2026-12');

    // Total cash_entries: 1 masuk (40000) + 2 pembalik (20000 + 20000), tidak ada kas baru untuk pengganti keringanan
    expect(CashEntry::query()->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'dues_payment.voided')->count())->toBe(2);

    Date::setTestNow();
});

test('trigger bulan terkunci menolak pembayaran pada bulan yang sudah diajukan atau terbit dan cash_entries bersifat append-only', function () {
    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createBillableHousehold('Hendra Wijaya', '6408040101902006', '2026-10-01');
    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-01-01', $bendahara, $ketua);

    // Kunci bulan 2026-11 dengan laporan kas status diajukan
    DB::table('cash_reports')->insert([
        'public_id' => (string) Str::ulid(),
        'period_month' => '2026-11-01',
        'status' => 'diajukan',
        'snapshot' => json_encode(['opening_balance' => 0, 'closing_balance' => 0]),
        'submitted_by' => $bendahara->id,
        'submitted_at' => Date::now(),
    ]);

    // Pembayaran dengan paid_on di bulan terkunci (2026-11) ditolak dan seluruh transaksi batal
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-11-20',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-11'],
        ],
    ])->assertSessionHasErrors('paid_on');

    expect(DuesPaymentBatch::query()->count())->toBe(0)
        ->and(DuesPayment::query()->count())->toBe(0)
        ->and(CashEntry::query()->count())->toBe(0);

    // Catat pada bulan berjalan yang tidak terkunci (2026-12) berhasil
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $household->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-11'],
        ],
    ])->assertSessionHas('success');

    $entry = CashEntry::query()->firstOrFail();

    // Trigger append-only menolak UPDATE dan DELETE pada cash_entries
    expect(fn () => DB::table('cash_entries')->where('id', $entry->id)->update(['amount' => 1]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('cash_entries')->where('id', $entry->id)->delete())
        ->toThrow(QueryException::class);
});

test('pencatatan bendahara untuk KK sendiri diberi label di database, audit log, dan halaman Inertia; validasi KK nonaktif & sebelum mulai tagihan bekerja', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $ketua = userWithRole('ketua');
    $ownHousehold = createBillableHousehold('Bendahara Sendiri', '6408040101902007', '2026-11-01');
    $inactiveHousehold = createBillableHousehold('KK Pindah', '6408040101902008', '2026-10-01', HouseholdStatus::Pindah);
    $bendahara = asBendahara(['household_id' => $ownHousehold->id]);

    $type = createDuesTypeWithApprovedRate('Iuran Kebersihan', 20000, '2026-11-01', $bendahara, $ketua);

    // KK nonaktif ditolak
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $inactiveHousehold->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-12'],
        ],
    ])->assertSessionHasErrors('household_public_id');

    // Bulan sebelum billing_start_month ditolak
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $ownHousehold->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-10'],
        ],
    ])->assertSessionHasErrors('items');

    // Catat untuk KK sendiri diizinkan dengan label is_self_household = true
    $this->post(route('pengurus.iuran.pembayaran.store'), [
        'household_public_id' => $ownHousehold->public_id,
        'paid_on' => '2026-12-12',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_public_id' => $type->public_id, 'period_month' => '2026-11'],
        ],
    ])->assertSessionHas('success');

    $payment = DuesPayment::query()->firstOrFail();
    expect($payment->is_self_household)->toBeTrue();

    $audit = AuditLog::query()->where('action', 'dues_payment.recorded')->firstOrFail();
    expect($audit->after['is_self_household'])->toBeTrue();

    // Cek kontrak Inertia untuk Bendahara (termasuk month_grid)
    $this->get(route('pengurus.iuran.pembayaran.index', [
        'household' => $ownHousehold->public_id,
        'dues_type' => $type->public_id,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Pembayaran')
            ->where('today', '2026-12-12')
            ->where('current_month', '2026-12')
            ->where('can.record', true)
            ->where('nav.items', fn ($items) => in_array('iuran.pembayaran', $items->all(), true))
            ->has('payments.data', 1)
            ->where('payments.data.0.public_id', $payment->public_id)
            ->where('payments.data.0.is_self_household', true)
            ->where('payments.data.0.can.void', true)
            ->has('month_grid', 8) // 2026-11 s.d. 2027-06
            ->where('month_grid.0.period_month', '2026-11')
            ->where('month_grid.0.status', 'lunas')
            ->where('month_grid.0.selectable', false)
            ->where('month_grid.1.period_month', '2026-12')
            ->where('month_grid.1.status', 'belum')
            ->where('month_grid.1.rate_amount', 20000)
            ->where('month_grid.1.selectable', true)
        );

    // Cek kontrak Inertia untuk Ketua (read-only)
    $this->actingAs($ketua)
        ->get(route('pengurus.iuran.pembayaran.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Pembayaran')
            ->where('can.record', false)
            ->where('payments.data.0.is_self_household', true)
            ->where('payments.data.0.can.void', false)
        );

    Date::setTestNow();
});
