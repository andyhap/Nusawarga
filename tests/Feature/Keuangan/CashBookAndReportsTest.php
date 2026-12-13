<?php

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Jobs\SendCashReportPublishedNotifications;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Notifikasi\Notifications\CashReportPending;
use App\Domain\Notifikasi\Notifications\CashReportPublished;
use App\Domain\Shared\Audit\AuditLog;
use Database\Seeders\CashCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function seedCashCategories(): void
{
    test()->seed(CashCategorySeeder::class);
}

test('otorisasi buku kas dan laporan bulanan mengikuti matriks peran', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));
    seedCashCategories();

    $masukCat = CashCategory::query()->where('direction', CashDirection::Masuk->value)->firstOrFail();

    // Warga ditolak di semua route pengurus kas & laporan kas
    asWarga();
    $this->get(route('pengurus.kas.index'))->assertForbidden();
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-10',
        'direction' => 'masuk',
        'amount' => 50000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Coba warga',
    ])->assertForbidden();
    $this->get(route('pengurus.laporan-kas.index'))->assertForbidden();
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-11']))->assertForbidden();
    $this->get(route('laporan-kas.index'))->assertOk();

    // Sekretaris boleh lihat buku kas, tetapi tidak boleh catat kas atau akses laporan pengurus
    asSekretaris();
    $this->get(route('pengurus.kas.index'))->assertOk();
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-10',
        'direction' => 'masuk',
        'amount' => 50000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Coba sekretaris',
    ])->assertForbidden();
    $this->get(route('pengurus.laporan-kas.index'))->assertForbidden();
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-11']))->assertForbidden();

    // Bendahara boleh catat kas dan ajukan laporan, tetapi tidak boleh setujui/tolak
    $bendahara = asBendahara();
    $this->get(route('pengurus.kas.index'))->assertOk();
    $this->get(route('pengurus.laporan-kas.index'))->assertOk();
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-11']))->assertRedirect();
    $this->post(route('pengurus.laporan-kas.approve', ['bulan' => '2026-11']))->assertForbidden();
    $this->post(route('pengurus.laporan-kas.reject', ['bulan' => '2026-11']), [
        'rejection_note' => 'Tolak sendiri',
    ])->assertForbidden();

    // Ketua boleh lihat buku kas & laporan pengurus, boleh setujui/tolak, tidak boleh catat kas atau ajukan
    asKetua();
    $this->get(route('pengurus.kas.index'))->assertOk();
    $this->get(route('pengurus.laporan-kas.index'))->assertOk();
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-10',
        'direction' => 'masuk',
        'amount' => 50000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Coba ketua',
    ])->assertForbidden();
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-10']))->assertForbidden();
    $this->post(route('pengurus.laporan-kas.approve', ['bulan' => '2026-11']))->assertRedirect();

    expect($bendahara->id)->toBeGreaterThan(0);

    Date::setTestNow();
});

test('bendahara mencatat entri kas manual dengan nota terenkripsi, saldo otomatis per pos, dan entri pembalik', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));
    Storage::fake('local');
    seedCashCategories();

    $masukCat = CashCategory::query()->where('direction', CashDirection::Masuk->value)->firstOrFail();
    $keluarCat = CashCategory::query()->where('direction', CashDirection::Keluar->value)->firstOrFail();
    $duesType = DuesType::query()->create(['name' => 'Iuran Kebersihan', 'is_active' => true]);

    $bendahara = asBendahara();

    // Kategori tidak cocok dengan arah ditolak
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-05',
        'direction' => 'keluar',
        'amount' => 25000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Kategori salah',
    ])->assertSessionHasErrors('category_public_id');

    // Catat pemasukan manual ke pos Umum dengan nota PDF terenkripsi
    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    $receiptFile = UploadedFile::fake()->createWithContent('nota-sumbangan.pdf', $pdfContent);

    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-05',
        'direction' => 'masuk',
        'amount' => 500000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Sumbangan warga untuk kas RT',
        'receipt' => $receiptFile,
    ])
        ->assertRedirect(route('pengurus.kas.index', ['month' => '2026-12']))
        ->assertSessionHas('success');

    // Catat pengeluaran pada pos Kebersihan
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-06',
        'direction' => 'keluar',
        'amount' => 150000,
        'dues_type_public_id' => $duesType->public_id,
        'category_public_id' => $keluarCat->public_id,
        'description' => 'Beli sapu dan gerobak sampah',
    ])->assertSessionHas('success');

    /** @var CashEntry $inEntry */
    $inEntry = CashEntry::query()->where('direction', CashDirection::Masuk->value)->firstOrFail();
    expect($inEntry->receipt_path)->not->toBeNull();

    // File di disk privat terenkripsi (bukan plaintext PDF)
    $rawStored = Storage::disk('local')->get($inEntry->receipt_path);
    expect($rawStored)->not->toContain('%PDF-1.4');

    // Bendahara, Sekretaris, Ketua bisa unduh nota terdekripsi; Warga ditolak 403
    $receiptUrl = route('files.show', ['module' => 'nota', 'publicId' => $inEntry->public_id]);
    $this->get($receiptUrl)->assertOk()->assertHeader('content-type', 'application/pdf');

    asSekretaris();
    $this->get($receiptUrl)->assertOk();

    asWarga();
    $this->get($receiptUrl)->assertNotFound();

    // Entri pembalik oleh Bendahara membalik pengeluaran 150.000
    $this->actingAs($bendahara);
    /** @var CashEntry $outEntry */
    $outEntry = CashEntry::query()->where('direction', CashDirection::Keluar->value)->firstOrFail();

    // Role aplikasi tidak punya hak UPDATE pada cash_entries, jadi pembalik tidak boleh memakai SELECT ... FOR UPDATE
    $lockingQueries = [];
    DB::listen(function ($query) use (&$lockingQueries): void {
        if (preg_match('/"cash_entries".*for (update|share|no key update|key share)/is', $query->sql) === 1) {
            $lockingQueries[] = $query->sql;
        }
    });

    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-12',
        'reverses_entry_public_id' => $outEntry->public_id,
        'description' => 'Koreksi batal beli gerobak',
    ])->assertSessionHas('success');

    expect($lockingQueries)->toBe([]);

    // Pembalik ganda ditolak
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-12-12',
        'reverses_entry_public_id' => $outEntry->public_id,
        'description' => 'Dobel balik',
    ])->assertSessionHasErrors('reverses_entry_public_id');

    // Cek kontrak Pengurus/Kas/Index: total saldo = 500.000 - 150.000 + 150.000 = 500.000
    $this->get(route('pengurus.kas.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Kas/Index')
            ->where('balances.total_balance', 500000)
            ->where('month_summary.opening_balance', 0)
            ->where('month_summary.closing_balance', 500000)
            ->where('month_summary.is_locked', false)
            ->where('can.create', true)
            ->has('entries.data', 3)
            ->where('entries.data.0.source', CashEntrySource::Pembalik->value)
            ->where('entries.data.0.running_balance', 500000)
        );

    expect(AuditLog::query()->where('action', 'cash_entry.recorded')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'cash_entry.reversed')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'cash_receipt.downloaded')->count())->toBe(2);

    Date::setTestNow();
});

test('alur laporan bulanan berurutan, kunci bulan di DB, tolak membuka kunci, dan terbit mengirim notifikasi warga via job', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));
    Queue::fake();
    seedCashCategories();

    $masukCat = CashCategory::query()->where('direction', CashDirection::Masuk->value)->firstOrFail();
    $ketua = userWithRole('ketua');
    $wargaAktif = userWithRole('warga');
    $wargaNonaktif = userWithRole('warga', ['is_active' => false]);
    $bendahara = asBendahara();

    // Catat pemasukan di Oktober 2026
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-10-15',
        'direction' => 'masuk',
        'amount' => 300000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Pemasukan Oktober',
    ])->assertSessionHas('success');

    // Mengajukan bulan berjalan (2026-12) ditolak
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-12']))
        ->assertSessionHasErrors('period_month');

    // Ajukan laporan pertama sistem (2026-10) -> mengunci Oktober & kirim CashReportPending ke Ketua
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-10']))
        ->assertRedirect(route('pengurus.laporan-kas.index'))
        ->assertSessionHas('success');

    expect($ketua->notifications()->where('type', CashReportPending::class)->count())->toBe(1);

    // Bulan Oktober terkunci di aplikasi maupun level DB
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-10-20',
        'direction' => 'masuk',
        'amount' => 50000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Coba masuk bulan terkunci',
    ])->assertSessionHasErrors('entry_date');

    expect(fn () => DB::transaction(static fn () => DB::table('cash_entries')->insert([
        'public_id' => (string) Str::ulid(),
        'entry_date' => '2026-10-25',
        'direction' => 'masuk',
        'amount' => 10000,
        'description' => 'Direct insert terkunci',
        'source' => 'manual',
        'recorded_by' => $bendahara->id,
    ])))->toThrow(QueryException::class);

    // Mengajukan 2026-11 sebelum 2026-10 terbit ditolak
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-11']))
        ->assertSessionHasErrors('period_month');

    // Warga tidak bisa melihat laporan 2026-10 yang masih berstatus diajukan (404)
    $this->actingAs($wargaAktif)
        ->get(route('laporan-kas.show', ['bulan' => '2026-10']))
        ->assertNotFound();

    // Ketua melihat counts.laporan_kas_menunggu = 1 dan menolak 2026-10 (tanpa catatan ditolak)
    $this->actingAs($ketua)
        ->get(route('pengurus.laporan-kas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/LaporanKas/Index')
            ->where('counts.laporan_kas_menunggu', 1)
            ->where('reports.0.period_month', '2026-10')
            ->where('reports.0.status', CashReportStatus::Diajukan->value)
            ->where('reports.0.can.approve', true)
            ->where('reports.0.can.reject', true)
        );

    $this->post(route('pengurus.laporan-kas.reject', ['bulan' => '2026-10']), [
        'rejection_note' => '',
    ])->assertSessionHasErrors('rejection_note');

    $this->post(route('pengurus.laporan-kas.reject', ['bulan' => '2026-10']), [
        'rejection_note' => 'Masih ada sumbangan 100.000 yang belum tercatat.',
    ])->assertSessionHas('success');

    // Kunci bulan 2026-10 terbuka kembali — Bendahara bisa mencatat tambahan lalu ajukan ulang
    $this->actingAs($bendahara);
    $this->post(route('pengurus.kas.store'), [
        'entry_date' => '2026-10-20',
        'direction' => 'masuk',
        'amount' => 100000,
        'category_public_id' => $masukCat->public_id,
        'description' => 'Tambahan sumbangan Oktober',
    ])->assertSessionHas('success');

    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-10']))
        ->assertSessionHas('success');

    // Ketua menyetujui 2026-10 -> snapshot dihitung ulang (400.000) & job notifikasi di-dispatch
    $this->actingAs($ketua);
    $this->post(route('pengurus.laporan-kas.approve', ['bulan' => '2026-10']))
        ->assertSessionHas('success');

    /** @var CashReport $octReport */
    $octReport = CashReport::query()->whereDate('period_month', '2026-10-01')->firstOrFail();
    expect($octReport->status)->toBe(CashReportStatus::Terbit)
        ->and($octReport->snapshot['closing_balance'])->toBe(400000);

    Queue::assertPushedOn('notifications', SendCashReportPublishedNotifications::class, static fn ($job): bool => $job->cashReportId === $octReport->id);

    // Jalankan job secara langsung -> hanya akun aktif menerima CashReportPublished
    config()->set('nusawarga.rt_label', 'RT 05 Contoh Dummy');
    (new SendCashReportPublishedNotifications($octReport->id))->handle();
    expect($wargaAktif->notifications()->where('type', CashReportPublished::class)->count())->toBe(1)
        ->and($wargaNonaktif->notifications()->count())->toBe(0)
        ->and($wargaAktif->notifications()->where('type', CashReportPublished::class)->first()->data['body'])
        ->toContain('Laporan kas RT 05 Contoh Dummy periode');

    // Sekarang Bendahara boleh mengajukan 2026-11 (urutan terpenuhi)
    $this->actingAs($bendahara);
    $this->post(route('pengurus.laporan-kas.submit', ['bulan' => '2026-11']))
        ->assertSessionHas('success');

    // Warga melihat laporan 2026-10 yang sudah terbit (tanpa melihat 2026-11 yang masih diajukan)
    $this->actingAs($wargaAktif)
        ->get(route('laporan-kas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('LaporanKas/Index')
            ->has('reports.data', 1)
            ->where('reports.data.0.period_month', '2026-10')
            ->where('reports.data.0.closing_balance', 400000)
        );

    $this->actingAs($wargaAktif)
        ->get(route('laporan-kas.show', ['bulan' => '2026-10']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('LaporanKas/Show')
            ->where('report.period_month', '2026-10')
            ->where('report.snapshot.opening_balance', 0)
            ->where('report.snapshot.total_in', 400000)
            ->where('report.snapshot.closing_balance', 400000)
        );

    Date::setTestNow();
});
