<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\RejectDocumentRequest;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Keuangan\Actions\RecordCashEntry;
use App\Domain\Keuangan\Actions\RecordDuesPayment;
use App\Domain\Keuangan\Actions\SubmitCashReport;
use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Database\Seeders\CashCategorySeeder;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: Household, 1: Resident, 2: User}
 */
function createDashboardHousehold(
    string $headName,
    string $kkNumber,
    string $billingStartMonth,
    ResidencyStatus $residencyStatus = ResidencyStatus::Tetap,
    Gender $gender = Gender::LakiLaki,
    string $birthDate = '1990-05-10',
    HouseholdStatus $status = HouseholdStatus::Aktif,
): array {
    $household = Household::factory()->create([
        'kk_number' => $kkNumber,
        'address' => "Jl. Dashboard — {$headName}",
        'residency_status' => $residencyStatus,
        'billing_start_month' => $billingStartMonth,
        'status' => $status,
    ]);

    $resident = Resident::factory()->create([
        'household_id' => $household->getKey(),
        'full_name' => $headName,
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
        'gender' => $gender,
        'birth_date' => $birthDate,
        'status' => $status === HouseholdStatus::Aktif ? ResidentStatus::Aktif : ResidentStatus::Pindah,
    ]);

    $user = User::factory()->warga()->create([
        'household_id' => $household->getKey(),
    ]);

    return [$household, $resident, $user];
}

test('hanya Ketua RT yang dapat mengakses dashboard dan melihat menu dashboard', function () {
    // Tamu diarahkan ke login
    $this->get(route('pengurus.dashboard'))
        ->assertRedirect(route('login'));

    // Warga, Sekretaris, Bendahara ditolak 403 dan tidak melihat 'dashboard' di nav.items
    foreach (['warga', 'sekretaris', 'bendahara'] as $role) {
        asRole($role);

        $this->get(route('pengurus.dashboard'))->assertForbidden();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('nav.items', fn ($items): bool => ! in_array('dashboard', $items->all(), true))
            );
    }

    // Gabungan Sekretaris + Bendahara tanpa Ketua tetap ditolak 403
    $sekBen = userWithRoles([Role::Sekretaris, Role::Bendahara]);
    $this->actingAs($sekBen)
        ->get(route('pengurus.dashboard'))
        ->assertForbidden();

    // Ketua diizinkan 200 dan melihat 'dashboard' di nav.items
    asKetua();

    $this->get(route('pengurus.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dashboard')
            ->where('nav.items', fn ($items): bool => in_array('dashboard', $items->all(), true))
        );
});

test('angka dashboard Ketua konsisten dengan halaman modul surat, kas, tunggakan, dan statistik', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));
    $this->seed(CashCategorySeeder::class);

    $sekretaris = userWithRole(Role::Sekretaris);
    $bendahara = userWithRole(Role::Bendahara);
    $ketua = userWithRole(Role::Ketua);

    // 4 KK aktif (3 tetap laki-laki dewasa, 1 pendatang perempuan lansia → memicu supresi <3 pada pendatang/perempuan/lansia)
    // + 1 KK pindah (tidak dihitung)
    [$hh1, $res1, $user1] = createDashboardHousehold('Warga Satu', '6408040101905001', '2026-10-01', ResidencyStatus::Tetap, Gender::LakiLaki, '1992-01-15');
    [$hh2, $res2, $user2] = createDashboardHousehold('Warga Dua', '6408040101905002', '2026-11-01', ResidencyStatus::Tetap, Gender::LakiLaki, '1988-03-20');
    [$hh3, $res3, $user3] = createDashboardHousehold('Warga Tiga', '6408040101905003', '2026-12-01', ResidencyStatus::Tetap, Gender::LakiLaki, '1995-07-05');
    [$hh4, $res4, $user4] = createDashboardHousehold('Warga Empat', '6408040101905004', '2026-12-01', ResidencyStatus::Pendatang, Gender::Perempuan, '1960-02-10');
    createDashboardHousehold('Warga Pindah', '6408040101905005', '2026-10-01', ResidencyStatus::Tetap, Gender::LakiLaki, '1985-04-01', HouseholdStatus::Pindah);

    // Modul Dokumen: buat 4 pengajuan di berbagai status (1 diajukan, 1 diverifikasi, 1 disetujui, 1 ditolak)
    $docType = app(CreateDocumentType::class)->execute([
        'code' => 'DOM',
        'name' => 'Surat Domisili',
        'description' => 'Surat keterangan domisili',
        'attachment_policy' => AttachmentPolicy::None,
        'is_active' => true,
    ], $sekretaris);

    $submitDoc = app(SubmitDocumentRequest::class);
    $verifyDoc = app(VerifyDocumentRequest::class);
    $approveDoc = app(ApproveDocumentRequest::class);
    $rejectDoc = app(RejectDocumentRequest::class);

    // 1. diajukan
    $submitDoc->handle($user1, $docType, $res1->public_id, 'Administrasi bank');

    // 2. diverifikasi (menunggu persetujuan Ketua)
    $req2 = $submitDoc->handle($user2, $docType, $res2->public_id, 'Daftar sekolah');
    $verifyDoc->handle($sekretaris, $req2);

    // 3. disetujui
    $req3 = $submitDoc->handle($user3, $docType, $res3->public_id, 'Beasiswa');
    $verifyDoc->handle($sekretaris, $req3);
    $approveDoc->handle($ketua, $req3);

    // 4. ditolak
    $req4 = $submitDoc->handle($user4, $docType, $res4->public_id, 'Pengajuan ditolak');
    $rejectDoc->handle($sekretaris, $req4, 'Data belum lengkap.');

    // Modul Keuangan: 1 jenis iuran, tarif disetujui 25.000 + 1 tarif draf (menunggu persetujuan Ketua)
    $duesType = DuesType::query()->create([
        'name' => 'Iuran Kebersihan',
        'is_active' => true,
    ]);

    DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 25000,
        'effective_from' => '2026-01-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);

    DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 30000,
        'effective_from' => '2027-01-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    // Pembayaran: hh1 bayar Okt, Nov, Des (lunas); hh2 bayar Nov saja (tunggak Des); hh3 & hh4 belum bayar Des
    $recordPayment = app(RecordDuesPayment::class);
    $recordPayment->execute([
        'household_id' => $hh1->id,
        'paid_on' => '2026-12-05',
        'method' => 'tunai',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_id' => $duesType->id, 'period_month' => '2026-10'],
            ['dues_type_id' => $duesType->id, 'period_month' => '2026-11'],
            ['dues_type_id' => $duesType->id, 'period_month' => '2026-12'],
        ],
    ], $bendahara);

    $recordPayment->execute([
        'household_id' => $hh2->id,
        'paid_on' => '2026-11-20',
        'method' => 'transfer',
        'kind' => 'bayar',
        'items' => [
            ['dues_type_id' => $duesType->id, 'period_month' => '2026-11'],
        ],
    ], $bendahara);

    // Transaksi kas manual: +100.000 (Nov), -35.000 (Des)
    $masukCat = CashCategory::query()->where('direction', CashDirection::Masuk->value)->firstOrFail();
    $keluarCat = CashCategory::query()->where('direction', CashDirection::Keluar->value)->firstOrFail();

    $recordCash = app(RecordCashEntry::class);
    $recordCash->execute([
        'entry_date' => '2026-11-10',
        'direction' => CashDirection::Masuk->value,
        'amount' => 100000,
        'dues_type_id' => null,
        'category_id' => $masukCat->id,
        'description' => 'Sumbangan warga',
    ], $bendahara);

    $recordCash->execute([
        'entry_date' => '2026-12-06',
        'direction' => CashDirection::Keluar->value,
        'amount' => 35000,
        'dues_type_id' => $duesType->id,
        'category_id' => $keluarCat->id,
        'description' => 'Pembelian kantong sampah',
    ], $bendahara);

    // Ajukan laporan kas Nov 2026 (status diajukan → menunggu persetujuan Ketua)
    app(SubmitCashReport::class)->execute('2026-11', $bendahara);

    // Ambil props dari Dashboard Ketua
    $dashboardProps = [];
    $this->actingAs($ketua)
        ->get(route('pengurus.dashboard'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$dashboardProps): void {
            $page->component('Pengurus/Dashboard')
                ->where('pending_approvals', [
                    'documents' => 1,
                    'dues_rates' => 1,
                    'cash_reports' => 1,
                    'total' => 3,
                ])
                ->where('finance.current_month', '2026-12')
                ->where('finance.cash_balance', 165000) // (75k + 25k) iuran + 100k masuk - 35k keluar
                ->where('finance.dues_compliance', [
                    'eligible_households' => 4,
                    'paid_households' => 1,
                    'paid_percentage' => 25,
                ])
                ->where('finance.arrears', [
                    'total_amount' => 75000, // hh2, hh3, hh4 masing-masing 1 bulan Des @25k
                    'total_months' => 3,
                    'households_with_arrears' => 3,
                    'as_of_month' => '2026-12',
                ])
                ->where('counts.tarif_menunggu', 1)
                ->where('counts.laporan_kas_menunggu', 1)
                ->where('counts.surat_perlu_tindakan', 1);

            $dashboardProps = $page->toArray()['props'];
        });

    // Bandingkan angka Dashboard dengan halaman modul asal:
    // 1. Modul Dokumen (/pengurus/surat)
    $docModuleProps = [];
    $this->actingAs($ketua)
        ->get(route('pengurus.dokumen.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$docModuleProps): void {
            $docModuleProps = $page->toArray()['props'];
        });

    expect($dashboardProps['documents']['status_counts'])
        ->toBe($docModuleProps['status_counts']);

    // 2. Modul Buku Kas (/pengurus/kas)
    $cashModuleProps = [];
    $this->actingAs($ketua)
        ->get(route('pengurus.kas.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$cashModuleProps): void {
            $cashModuleProps = $page->toArray()['props'];
        });

    expect($dashboardProps['finance']['cash_balance'])
        ->toBe($cashModuleProps['balances']['total_balance'])
        ->and($dashboardProps['finance']['cash_by_post'])
        ->toBe($cashModuleProps['balances']['by_post']);

    // 3. Modul Rekap Tunggakan (/pengurus/iuran/tunggakan)
    $arrearsModuleProps = [];
    $this->actingAs($ketua)
        ->get(route('pengurus.iuran.tunggakan.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$arrearsModuleProps): void {
            $arrearsModuleProps = $page->toArray()['props'];
        });

    expect($dashboardProps['finance']['arrears']['total_amount'])
        ->toBe($arrearsModuleProps['summary']['total_arrears_amount'])
        ->and($dashboardProps['finance']['arrears']['total_months'])
        ->toBe($arrearsModuleProps['summary']['total_arrears_months'])
        ->and($dashboardProps['finance']['arrears']['households_with_arrears'])
        ->toBe($arrearsModuleProps['summary']['households_with_arrears'])
        ->and($dashboardProps['finance']['arrears']['as_of_month'])
        ->toBe($arrearsModuleProps['summary']['as_of_month']);

    // 4. Persentase lunas bulan berjalan dari ArrearsCalculator
    $expectedCompliance = app(ArrearsCalculator::class)
        ->paidPercentageForMonth(Date::create(2026, 12, 1, 0, 0, 0, 'Asia/Makassar'));
    expect($dashboardProps['finance']['dues_compliance']['eligible_households'])
        ->toBe($expectedCompliance['eligible_households'])
        ->and($dashboardProps['finance']['dues_compliance']['paid_households'])
        ->toBe($expectedCompliance['paid_households'])
        ->and((float) $dashboardProps['finance']['dues_compliance']['paid_percentage'])
        ->toBe($expectedCompliance['paid_percentage']);

    // 5. Modul Statistik Penduduk (/statistik), termasuk supresi <3
    $statsModuleProps = [];
    $this->actingAs($ketua)
        ->get(route('statistik.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$statsModuleProps): void {
            $statsModuleProps = $page->toArray()['props'];
        });

    expect($dashboardProps['statistics']['total_households'])
        ->toBe($statsModuleProps['statistics']['total_households'])
        ->and($dashboardProps['statistics']['total_residents'])
        ->toBe($statsModuleProps['statistics']['total_residents'])
        ->and($dashboardProps['statistics']['gender'])
        ->toBe($statsModuleProps['statistics']['gender'])
        ->and($dashboardProps['statistics']['age_groups'])
        ->toBe($statsModuleProps['statistics']['age_groups'])
        ->and($dashboardProps['statistics']['residency'])
        ->toBe($statsModuleProps['statistics']['residency']);

    // Pastikan supresi <3 tetap aktif di dashboard (1 perempuan → "<3", count null)
    $perempuan = collect($dashboardProps['statistics']['gender'])->firstWhere('key', 'P');
    expect($perempuan)->toMatchArray([
        'count' => null,
        'display' => '<3',
        'is_suppressed' => true,
    ]);

    Date::setTestNow();
});

test('dashboard Ketua menangani kondisi data kosong dengan aman', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    asKetua();

    $this->get(route('pengurus.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dashboard')
            ->where('pending_approvals', [
                'documents' => 0,
                'dues_rates' => 0,
                'cash_reports' => 0,
                'total' => 0,
            ])
            ->where('documents.status_counts.semua', 0)
            ->where('documents.status_counts.perlu_tindakan', 0)
            ->where('finance.current_month', '2026-12')
            ->where('finance.cash_balance', 0)
            ->where('finance.dues_compliance.eligible_households', 0)
            ->where('finance.dues_compliance.paid_households', 0)
            ->where('finance.dues_compliance.paid_percentage', 100)
            ->where('finance.arrears.total_amount', 0)
            ->where('finance.arrears.total_months', 0)
            ->where('finance.arrears.households_with_arrears', 0)
            ->where('statistics.total_households.display', '0')
            ->where('statistics.total_residents.display', '0')
        );

    Date::setTestNow();
});
