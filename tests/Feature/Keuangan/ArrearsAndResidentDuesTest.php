<?php

use App\Domain\Keuangan\Actions\RecordDuesPayment;
use App\Domain\Keuangan\Actions\VoidDuesPayment;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

function createArrearsHousehold(
    string $headName,
    string $kkNumber,
    string $billingStartMonth,
    HouseholdStatus $status = HouseholdStatus::Aktif,
): Household {
    $household = Household::factory()->create([
        'kk_number' => $kkNumber,
        'address' => "Jl. Merpati — {$headName}",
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

function addApprovedRate(DuesType $type, int $amount, string $effectiveFrom, User $bendahara, User $ketua): DuesRate
{
    return DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => $amount,
        'effective_from' => $effectiveFrom,
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);
}

test('otorisasi route tunggakan dan mulai tagihan mengikuti matriks peran', function () {
    $household = createArrearsHousehold('Warga Uji', '6408040101903001', '2026-10-01');

    foreach (['warga', 'sekretaris'] as $role) {
        asRole($role);

        $this->get(route('pengurus.iuran.tunggakan.index'))->assertForbidden();
        $this->put(route('pengurus.kk.billing-start.update', $household), [
            'billing_start_month' => '2026-08',
        ])->assertForbidden();
    }

    // Ketua boleh lihat rekap tunggakan tetapi tidak boleh mengubah bulan mulai tagihan
    asKetua();

    $this->get(route('pengurus.iuran.tunggakan.index'))->assertOk();
    $this->put(route('pengurus.kk.billing-start.update', $household), [
        'billing_start_month' => '2026-08',
    ])->assertForbidden();

    // Bendahara boleh keduanya
    asBendahara();

    $this->get(route('pengurus.iuran.tunggakan.index'))->assertOk();
    $this->put(route('pengurus.kk.billing-start.update', $household), [
        'billing_start_month' => '2026-08',
    ])->assertRedirect();
});

test('perhitungan tunggakan memakai tarif berlaku per bulan, menghormati keringanan, void, dan KK baru di tengah tahun', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $bendahara = userWithRole('bendahara');
    $ketua = userWithRole('ketua');

    $type = DuesType::query()->create([
        'name' => 'Iuran Kebersihan',
        'is_active' => true,
    ]);

    // Tarif berubah di tengah tahun: Sep-Okt 15.000, Nov 20.000, Des 25.000
    addApprovedRate($type, 15000, '2026-01-01', $bendahara, $ketua);
    addApprovedRate($type, 20000, '2026-11-01', $bendahara, $ketua);
    addApprovedRate($type, 25000, '2026-12-01', $bendahara, $ketua);

    // Tarif draf 99.000 tidak boleh ikut dihitung
    DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => 99000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    // KK lama mulai Sep 2026
    $kkLama = createArrearsHousehold('KK Lama', '6408040101903002', '2026-09-01');
    // KK baru bergabung Nov 2026 (tidak boleh ditagih Sep & Okt)
    $kkBaru = createArrearsHousehold('KK Baru', '6408040101903003', '2026-11-01');
    // KK pindah tidak masuk tunggakan
    createArrearsHousehold('KK Pindah', '6408040101903004', '2026-09-01', HouseholdStatus::Pindah);

    $recordAction = app(RecordDuesPayment::class);
    $voidAction = app(VoidDuesPayment::class);
    $calculator = app(ArrearsCalculator::class);
    $asOf = Date::now('Asia/Makassar')->startOfMonth();

    // KK Lama: bayar Sep (15.000), keringanan Okt (0), bayar Nov (20.000) lalu di-void -> tersisa Nov (20.000) & Des (25.000) = 45.000
    $recordAction->execute([
        'household_id' => $kkLama->id,
        'paid_on' => '2026-12-05',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_id' => $type->id, 'period_month' => '2026-09'],
            ['dues_type_id' => $type->id, 'period_month' => '2026-11'],
        ],
    ], $bendahara);

    $recordAction->execute([
        'household_id' => $kkLama->id,
        'paid_on' => '2026-12-05',
        'method' => 'tunai',
        'kind' => 'keringanan',
        'note' => 'Keringanan bulan Oktober',
        'items' => [
            ['dues_type_id' => $type->id, 'period_month' => '2026-10'],
        ],
    ], $bendahara);

    /** @var DuesPayment $novPayment */
    $novPayment = DuesPayment::query()
        ->where('household_id', $kkLama->id)
        ->whereDate('period_month', '2026-11-01')
        ->firstOrFail();

    $voidAction->execute($novPayment, 'Koreksi salah catat', $bendahara);

    $arrearsLama = $calculator->calculateForHousehold($kkLama, $asOf);
    expect($arrearsLama['total_arrears_months'])->toBe(2)
        ->and($arrearsLama['total_arrears_amount'])->toBe(45000) // 20.000 (Nov) + 25.000 (Des)
        ->and($arrearsLama['by_type'][$type->id]['unpaid_months'])->toBe(['2026-11', '2026-12']);

    // KK Baru: belum bayar Nov (20.000) & Des (25.000) = 45.000; Sep & Okt tidak ditagih
    $arrearsBaru = $calculator->calculateForHousehold($kkBaru, $asOf);
    expect($arrearsBaru['total_arrears_months'])->toBe(2)
        ->and($arrearsBaru['total_arrears_amount'])->toBe(45000)
        ->and($arrearsBaru['by_type'][$type->id]['unpaid_months'])->toBe(['2026-11', '2026-12']);

    // Persentase lunas bulan 2026-12 = 0% (0 dari 2 KK aktif)
    $pctBefore = $calculator->paidPercentageForMonth($asOf);
    expect($pctBefore['eligible_households'])->toBe(2)
        ->and($pctBefore['paid_households'])->toBe(0)
        ->and($pctBefore['paid_percentage'])->toBe(0.0);

    // Setelah KK Baru bayar Des 2026, persentase lunas menjadi 50%
    $recordAction->execute([
        'household_id' => $kkBaru->id,
        'paid_on' => '2026-12-12',
        'method' => 'transfer',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_id' => $type->id, 'period_month' => '2026-12'],
        ],
    ], $bendahara);

    $pctAfter = $calculator->paidPercentageForMonth($asOf);
    expect($pctAfter['paid_households'])->toBe(1)
        ->and($pctAfter['paid_percentage'])->toBe(50.0);

    Date::setTestNow();
});

test('bendahara dapat memundurkan bulan mulai tagihan untuk tunggakan lama tetapi tidak boleh memajukan melewati pembayaran aktif', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $ketua = userWithRole('ketua');
    $bendahara = asBendahara();
    $household = createArrearsHousehold('Pak Darmawan', '6408040101903005', '2026-11-01');
    $type = DuesType::query()->create(['name' => 'Iuran Keamanan', 'is_active' => true]);
    addApprovedRate($type, 10000, '2026-01-01', $bendahara, $ketua);

    // Bayar 2026-11
    app(RecordDuesPayment::class)->execute([
        'household_id' => $household->id,
        'paid_on' => '2026-12-01',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_id' => $type->id, 'period_month' => '2026-11'],
        ],
    ], $bendahara);

    // Memajukan ke 2026-12 melewati pembayaran aktif 2026-11 ditolak
    $this->put(route('pengurus.kk.billing-start.update', $household), [
        'billing_start_month' => '2026-12',
    ])->assertSessionHasErrors('billing_start_month');

    // Memundurkan ke 2026-09 untuk memasukkan tunggakan lama berhasil + audit
    $this->put(route('pengurus.kk.billing-start.update', $household), [
        'billing_start_month' => '2026-09',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $household->refresh();
    expect($household->billing_start_month->toDateString())->toBe('2026-09-01');

    // Tunggakan kini mencakup Sep, Okt, Des (Nov sudah lunas) = 3 x 10.000 = 30.000
    $arrears = app(ArrearsCalculator::class)->calculateForHousehold($household, Date::now('Asia/Makassar')->startOfMonth());
    expect($arrears['total_arrears_months'])->toBe(3)
        ->and($arrears['total_arrears_amount'])->toBe(30000);

    expect(AuditLog::query()->where('action', 'household.billing_start_updated')->where('actor_user_id', $bendahara->id)->exists())->toBeTrue();

    Date::setTestNow();
});

test('kontrak halaman Iuran/Index, Pengurus/Iuran/Tunggakan, dan bagian iuran Pengurus/Kk/Show cocok', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $ketua = userWithRole('ketua');
    $sekretaris = userWithRole('sekretaris');
    $household = createArrearsHousehold('Warga Transparan', '6408040101903006', '2026-10-01');
    $bendahara = userWithRole('bendahara', ['household_id' => $household->id]);
    $wargaLainHousehold = createArrearsHousehold('Warga Lain', '6408040101903007', '2026-12-01');
    $warga = userWithRole('warga', ['household_id' => $wargaLainHousehold->id]);

    $type = DuesType::query()->create(['name' => 'Iuran Kebersihan', 'is_active' => true]);
    addApprovedRate($type, 20000, '2026-01-01', $bendahara, $ketua);

    // Bendahara mencatat pembayaran 2026-10 (bayar) dan 2026-11 (keringanan) untuk KK-nya sendiri; 2026-12 belum
    app(RecordDuesPayment::class)->execute([
        'household_id' => $household->id,
        'paid_on' => '2026-12-01',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [['dues_type_id' => $type->id, 'period_month' => '2026-10']],
    ], $bendahara);

    app(RecordDuesPayment::class)->execute([
        'household_id' => $household->id,
        'paid_on' => '2026-12-02',
        'method' => 'tunai',
        'kind' => 'keringanan',
        'note' => 'Keringanan Nov',
        'items' => [['dues_type_id' => $type->id, 'period_month' => '2026-11']],
    ], $bendahara);

    // 1. Halaman warga /iuran (KK Bendahara sendiri: 10 lunas, 11 keringanan, 12 belum; dan KK warga lain hanya melihat miliknya sendiri)
    $this->actingAs($bendahara)
        ->get(route('iuran.index', ['year' => 2026]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Iuran/Index')
            ->where('year', 2026)
            ->where('current_month', '2026-12')
            ->where('household.public_id', $household->public_id)
            ->where('household.billing_start_month', '2026-10')
            ->where('summary.total_arrears_months', 1)
            ->where('summary.total_arrears_amount', 20000)
            ->where('summary.is_up_to_date', false)
            ->has('dues_types', 1)
            ->has('dues_types.0.months', 12)
            ->where('dues_types.0.months.8.status', 'tidak_ditagih') // 2026-09
            ->where('dues_types.0.months.9.status', 'lunas')         // 2026-10
            ->where('dues_types.0.months.10.status', 'keringanan')   // 2026-11
            ->where('dues_types.0.months.11.status', 'belum')        // 2026-12
        );

    $this->actingAs($warga)
        ->get(route('iuran.index', ['year' => 2026]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Iuran/Index')
            ->where('household.public_id', $wargaLainHousehold->public_id)
            ->where('summary.total_arrears_months', 1)
            ->where('summary.total_arrears_amount', 20000)
        );

    // 2. Halaman pengurus /pengurus/iuran/tunggakan (Bendahara)
    $this->actingAs($bendahara)
        ->get(route('pengurus.iuran.tunggakan.index', ['status' => 'menunggak', 'q' => 'Warga Transparan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Tunggakan')
            ->where('summary.households_with_arrears', 2)
            ->where('summary.total_arrears_amount', 40000)
            ->where('can.record_payment', true)
            ->where('nav.items', fn ($items) => in_array('iuran.tunggakan', $items->all(), true))
            ->has('rows.data', 1)
            ->where('rows.data.0.household_public_id', $household->public_id)
            ->where('rows.data.0.has_self_recorded_payment', true)
            ->where('rows.data.0.can.update_billing_start', true)
            ->where('rows.data.0.can.view_household', false)
        );

    $this->actingAs($ketua)
        ->get(route('pengurus.iuran.tunggakan.index', ['status' => 'menunggak', 'q' => 'Warga Transparan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Tunggakan')
            ->where('rows.data.0.can.update_billing_start', false)
            ->where('rows.data.0.can.view_household', true)
        );

    // 3. Halaman Pengurus/Kk/Show (Sekretaris melihat dues_summary, can.update_billing_start = false)
    $this->actingAs($sekretaris)
        ->get(route('pengurus.kk.show', $household))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Kk/Show')
            ->where('dues_summary.billing_start_month', '2026-10')
            ->where('dues_summary.total_arrears_months', 1)
            ->where('dues_summary.total_arrears_amount', 20000)
            ->where('can.update_billing_start', false)
        );

    // 4. Dual-role Sekretaris + Bendahara pada Pengurus/Kk/Show punya can.update_billing_start = true
    asRoles(['sekretaris', 'bendahara']);
    $this->get(route('pengurus.kk.show', $household))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Kk/Show')
            ->where('can.update_billing_start', true)
        );

    Date::setTestNow();
});

test('bulan sebelum tarif pertama berlaku tampil tidak ditagih di Iuran/Index, sesuai perhitungan tunggakan', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $ketua = userWithRole('ketua');
    $household = createArrearsHousehold('Warga Tarif Baru', '6408040101903008', '2026-01-01');
    $bendahara = userWithRole('bendahara');
    $warga = userWithRole('warga', ['household_id' => $household->id]);

    $type = DuesType::query()->create(['name' => 'Iuran Sosial', 'is_active' => true]);
    addApprovedRate($type, 5000, '2026-06-01', $bendahara, $ketua);

    $this->actingAs($warga)
        ->get(route('iuran.index', ['year' => 2026]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Iuran/Index')
            ->where('summary.total_arrears_months', 7)
            ->where('summary.total_arrears_amount', 35000)
            ->where('dues_types.0.months.0.status', 'tidak_ditagih') // 2026-01
            ->where('dues_types.0.months.0.amount', null)
            ->where('dues_types.0.months.4.status', 'tidak_ditagih') // 2026-05
            ->where('dues_types.0.months.5.status', 'belum')         // 2026-06
            ->where('dues_types.0.months.5.amount', 5000)
        );

    Date::setTestNow();
});
