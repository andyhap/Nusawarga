<?php

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Notifikasi\Notifications\DuesRatePending;
use App\Domain\Shared\Audit\AuditLog;
use Database\Seeders\CashCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('warga dan sekretaris ditolak mengakses seluruh route jenis iuran dan tarif', function (string $role) {
    $bendahara = userWithRole('bendahara');

    $duesType = DuesType::query()->create([
        'name' => 'Iuran Kebersihan',
        'description' => 'Pengangkutan sampah RT',
        'is_active' => true,
    ]);

    $rate = DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 25000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    asRole($role);

    $this->get(route('pengurus.iuran.jenis.index'))->assertForbidden();
    $this->post(route('pengurus.iuran.jenis.store'), [
        'name' => 'Iuran Baru',
    ])->assertForbidden();
    $this->put(route('pengurus.iuran.jenis.update', $duesType), [
        'name' => 'Iuran Ubah',
        'is_active' => true,
    ])->assertForbidden();
    $this->post(route('pengurus.iuran.tarif.store'), [
        'dues_type_public_id' => $duesType->public_id,
        'amount' => 30000,
        'effective_from' => '2027-01',
    ])->assertForbidden();
    $this->put(route('pengurus.iuran.tarif.update', $rate), [
        'amount' => 30000,
        'effective_from' => '2027-01',
    ])->assertForbidden();
    $this->delete(route('pengurus.iuran.tarif.destroy', $rate))->assertForbidden();
    $this->post(route('pengurus.iuran.tarif.approve', $rate))->assertForbidden();
    $this->post(route('pengurus.iuran.tarif.reject', $rate), [
        'decision_note' => 'Ditolak',
    ])->assertForbidden();
})->with(['warga', 'sekretaris']);

test('ketua tidak dapat mengelola jenis iuran atau draf tarif, dan bendahara tidak dapat menyetujui atau menolak tarif', function () {
    $bendahara = asBendahara();

    $duesType = DuesType::query()->create([
        'name' => 'Iuran Keamanan',
        'is_active' => true,
    ]);

    $rate = DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 20000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    // Bendahara tidak bisa setujui/tolak
    $this->post(route('pengurus.iuran.tarif.approve', $rate))->assertForbidden();
    $this->post(route('pengurus.iuran.tarif.reject', $rate), [
        'decision_note' => 'Coba tolak sendiri',
    ])->assertForbidden();

    // Ketua tidak bisa tambah/ubah jenis iuran atau buat/ubah/hapus draf tarif
    asKetua();

    $this->post(route('pengurus.iuran.jenis.store'), [
        'name' => 'Iuran Sosial',
    ])->assertForbidden();
    $this->put(route('pengurus.iuran.jenis.update', $duesType), [
        'name' => 'Iuran Keamanan Baru',
        'is_active' => true,
    ])->assertForbidden();
    $this->post(route('pengurus.iuran.tarif.store'), [
        'dues_type_public_id' => $duesType->public_id,
        'amount' => 30000,
        'effective_from' => '2027-01',
    ])->assertForbidden();
    $this->put(route('pengurus.iuran.tarif.update', $rate), [
        'amount' => 25000,
        'effective_from' => '2026-12',
    ])->assertForbidden();
    $this->delete(route('pengurus.iuran.tarif.destroy', $rate))->assertForbidden();
});

test('bendahara dapat membuat dan memperbarui jenis iuran dengan validasi nama unik dan audit log', function () {
    $bendahara = asBendahara();

    $this->post(route('pengurus.iuran.jenis.store'), [
        'name' => 'Iuran Kebersihan',
        'description' => 'Biaya pengangkutan sampah bulanan',
        'is_active' => true,
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $type = DuesType::query()->where('name', 'Iuran Kebersihan')->first();
    expect($type)->not->toBeNull()
        ->and($type->is_active)->toBeTrue();

    // Duplikat nama ditolak
    $this->post(route('pengurus.iuran.jenis.store'), [
        'name' => 'Iuran Kebersihan',
    ])->assertSessionHasErrors('name');

    // Perbarui jenis iuran termasuk nonaktifkan tanpa hard delete
    $this->put(route('pengurus.iuran.jenis.update', $type), [
        'name' => 'Iuran Kebersihan & Lingkungan',
        'description' => 'Diperbarui',
        'is_active' => false,
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->name)->toBe('Iuran Kebersihan & Lingkungan')
        ->and($type->description)->toBe('Diperbarui')
        ->and($type->is_active)->toBeFalse();

    expect(AuditLog::query()->where('action', 'dues_type.created')->where('actor_user_id', $bendahara->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'dues_type.updated')->where('actor_user_id', $bendahara->id)->exists())->toBeTrue();
});

test('bendahara mengajukan draf tarif mengirim notifikasi DuesRatePending ke ketua serta dapat mengubah dan menghapus draf', function () {
    $ketua = userWithRole('ketua');
    $sekretaris = userWithRole('sekretaris');
    $bendahara = asBendahara();

    $duesType = DuesType::query()->create([
        'name' => 'Iuran Kas RT',
        'is_active' => true,
    ]);

    // Validasi input tidak sah
    $this->post(route('pengurus.iuran.tarif.store'), [
        'dues_type_public_id' => $duesType->public_id,
        'amount' => 0,
        'effective_from' => '2026-12-15',
    ])->assertSessionHasErrors(['amount', 'effective_from']);

    // Pengajuan valid
    $this->post(route('pengurus.iuran.tarif.store'), [
        'dues_type_public_id' => $duesType->public_id,
        'amount' => 25000,
        'effective_from' => '2027-01',
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $rate = DuesRate::query()->where('dues_type_id', $duesType->id)->first();
    expect($rate)->not->toBeNull()
        ->and($rate->status)->toBe(DuesRateStatus::Draf)
        ->and($rate->amount)->toBe(25000)
        ->and($rate->effective_from->toDateString())->toBe('2027-01-01')
        ->and($rate->proposed_by)->toBe($bendahara->id);

    // Notifikasi in-app DuesRatePending terkirim hanya ke Ketua
    expect($ketua->notifications()->where('type', DuesRatePending::class)->count())->toBe(1)
        ->and($sekretaris->notifications()->count())->toBe(0);

    $notificationData = $ketua->notifications()->first()->data;
    expect($notificationData['kind'])->toBe('dues_rate_pending')
        ->and($notificationData['related_type'])->toBe('dues_rate')
        ->and($notificationData['related_public_id'])->toBe($rate->public_id)
        ->and($notificationData['url'])->toBe('/pengurus/iuran/jenis');

    // Bendahara ubah draf
    $this->put(route('pengurus.iuran.tarif.update', $rate), [
        'amount' => 30000,
        'effective_from' => '2027-02',
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $rate->refresh();
    expect($rate->amount)->toBe(30000)
        ->and($rate->effective_from->toDateString())->toBe('2027-02-01');

    // Bendahara hapus draf
    $this->delete(route('pengurus.iuran.tarif.destroy', $rate))
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    expect(DuesRate::query()->whereKey($rate->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'dues_rate.proposed')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'dues_rate.updated')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'dues_rate.deleted')->exists())->toBeTrue();
});

test('ketua menyetujui dan menolak tarif; tarif disetujui immutable dan tidak boleh duplikat effective_from', function () {
    $bendahara = userWithRole('bendahara');
    $ketua = asKetua();

    $duesType = DuesType::query()->create([
        'name' => 'Iuran Keamanan',
        'is_active' => true,
    ]);

    $rateA = DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 25000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    $rateB = DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 30000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    $rateC = DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 40000,
        'effective_from' => '2027-01-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    // Setujui tarif pertama
    $this->post(route('pengurus.iuran.tarif.approve', $rateA), [
        'decision_note' => 'Sesuai hasil rapat warga.',
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $rateA->refresh();
    expect($rateA->status)->toBe(DuesRateStatus::Disetujui)
        ->and($rateA->approved_by)->toBe($ketua->id)
        ->and($rateA->approved_at)->not->toBeNull()
        ->and($rateA->decision_note)->toBe('Sesuai hasil rapat warga.');

    // Menyetujui tarif kedua dengan effective_from sama ditolak
    $this->post(route('pengurus.iuran.tarif.approve', $rateB))
        ->assertSessionHasErrors('effective_from');

    expect($rateB->fresh()->status)->toBe(DuesRateStatus::Draf);

    // Tolak tarif C tanpa catatan ditolak validasi
    $this->post(route('pengurus.iuran.tarif.reject', $rateC), [
        'decision_note' => '',
    ])->assertSessionHasErrors('decision_note');

    // Tolak tarif C dengan catatan
    $this->post(route('pengurus.iuran.tarif.reject', $rateC), [
        'decision_note' => 'Kenaikan terlalu tinggi untuk awal tahun.',
    ])
        ->assertRedirect(route('pengurus.iuran.jenis.index'))
        ->assertSessionHas('success');

    $rateC->refresh();
    expect($rateC->status)->toBe(DuesRateStatus::Ditolak)
        ->and($rateC->approved_by)->toBe($ketua->id)
        ->and($rateC->decision_note)->toBe('Kenaikan terlalu tinggi untuk awal tahun.');

    // Tarif yang sudah disetujui/ditolak tidak bisa diputuskan lagi
    $this->post(route('pengurus.iuran.tarif.approve', $rateA))
        ->assertSessionHasErrors('status');
    $this->post(route('pengurus.iuran.tarif.reject', $rateA), [
        'decision_note' => 'Batal',
    ])->assertSessionHasErrors('status');

    // Bendahara tidak bisa mengubah atau menghapus tarif yang sudah disetujui maupun ditolak
    $this->actingAs($bendahara);

    $this->put(route('pengurus.iuran.tarif.update', $rateA), [
        'amount' => 99000,
        'effective_from' => '2026-12',
    ])->assertSessionHasErrors('status');

    $this->delete(route('pengurus.iuran.tarif.destroy', $rateA))
        ->assertSessionHasErrors('status');

    $this->put(route('pengurus.iuran.tarif.update', $rateC), [
        'amount' => 35000,
        'effective_from' => '2027-01',
    ])->assertSessionHasErrors('status');

    $this->delete(route('pengurus.iuran.tarif.destroy', $rateC))
        ->assertSessionHasErrors('status');

    expect($rateA->fresh()->amount)->toBe(25000)
        ->and(DuesRate::query()->whereKey($rateA->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'dues_rate.approved')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'dues_rate.rejected')->exists())->toBeTrue();
});

test('constraint database menolak duplikat tarif disetujui, nominal <= 0, tanggal bukan tanggal 1, dan ditolak tanpa catatan', function () {
    $bendahara = userWithRole('bendahara');
    $ketua = userWithRole('ketua');

    $duesType = DuesType::query()->create([
        'name' => 'Iuran Sampah',
        'is_active' => true,
    ]);

    DuesRate::query()->create([
        'dues_type_id' => $duesType->id,
        'amount' => 15000,
        'effective_from' => '2026-12-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);

    // Partial unique index menolak dua tarif disetujui dengan effective_from sama
    expect(fn () => DB::table('dues_rates')->insert([
        'public_id' => (string) Str::ulid(),
        'dues_type_id' => $duesType->id,
        'amount' => 20000,
        'effective_from' => '2026-12-01',
        'status' => 'disetujui',
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]))->toThrow(QueryException::class);

    // CHECK amount > 0
    expect(fn () => DB::table('dues_rates')->insert([
        'public_id' => (string) Str::ulid(),
        'dues_type_id' => $duesType->id,
        'amount' => 0,
        'effective_from' => '2027-01-01',
        'status' => 'draf',
        'proposed_by' => $bendahara->id,
    ]))->toThrow(QueryException::class);

    // CHECK tanggal 1
    expect(fn () => DB::table('dues_rates')->insert([
        'public_id' => (string) Str::ulid(),
        'dues_type_id' => $duesType->id,
        'amount' => 15000,
        'effective_from' => '2027-01-15',
        'status' => 'draf',
        'proposed_by' => $bendahara->id,
    ]))->toThrow(QueryException::class);

    // CHECK ditolak wajib punya decision_note
    expect(fn () => DB::table('dues_rates')->insert([
        'public_id' => (string) Str::ulid(),
        'dues_type_id' => $duesType->id,
        'amount' => 15000,
        'effective_from' => '2027-02-01',
        'status' => 'ditolak',
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
        'decision_note' => null,
    ]))->toThrow(QueryException::class);
});

test('kontrak halaman Pengurus/Iuran/Jenis, nav.items, dan counts.tarif_menunggu cocok untuk bendahara dan ketua', function () {
    Date::setTestNow(Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar'));

    $bendahara = userWithRole('bendahara');
    $ketua = userWithRole('ketua');

    $type = DuesType::query()->create([
        'name' => 'Iuran Kebersihan',
        'description' => 'Pos kas kebersihan',
        'is_active' => true,
    ]);

    // Tarif lama (disetujui)
    DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => 15000,
        'effective_from' => '2026-01-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now()->subMonths(6),
    ]);

    // Tarif berlaku bulan berjalan (disetujui)
    $currentRate = DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => 20000,
        'effective_from' => '2026-10-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now()->subMonths(2),
    ]);

    // Tarif masa depan (disetujui, belum berlaku di 2026-12)
    DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => 25000,
        'effective_from' => '2027-01-01',
        'status' => DuesRateStatus::Disetujui->value,
        'proposed_by' => $bendahara->id,
        'approved_by' => $ketua->id,
        'approved_at' => Date::now(),
    ]);

    // Tarif draf menunggu persetujuan
    $draftRate = DuesRate::query()->create([
        'dues_type_id' => $type->id,
        'amount' => 30000,
        'effective_from' => '2027-06-01',
        'status' => DuesRateStatus::Draf->value,
        'proposed_by' => $bendahara->id,
    ]);

    // Bendahara
    $this->actingAs($bendahara)
        ->get(route('pengurus.iuran.jenis.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Jenis')
            ->where('current_month', '2026-12')
            ->where('pending_rates_total', 1)
            ->where('can.create_type', true)
            ->where('can.propose_rate', true)
            ->where('nav.items', fn ($items) => in_array('iuran.jenis', $items->all(), true))
            ->missing('counts.tarif_menunggu')
            ->has('dues_types', 1)
            ->where('dues_types.0.public_id', $type->public_id)
            ->where('dues_types.0.current_rate.public_id', $currentRate->public_id)
            ->where('dues_types.0.current_rate.amount', 20000)
            ->where('dues_types.0.current_rate.effective_from', '2026-10')
            ->where('dues_types.0.pending_rates_count', 1)
            ->where('dues_types.0.can.update', true)
            ->has('dues_types.0.rates', 4)
            ->where('dues_types.0.rates.0.public_id', $draftRate->public_id)
            ->where('dues_types.0.rates.0.can.update', true)
            ->where('dues_types.0.rates.0.can.delete', true)
            ->where('dues_types.0.rates.0.can.approve', false)
            ->where('dues_types.0.rates.0.can.reject', false)
            ->where('dues_types.0.rates.1.can.update', false)
            ->where('dues_types.0.rates.1.can.delete', false)
        );

    // Ketua
    $this->actingAs($ketua)
        ->get(route('pengurus.iuran.jenis.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Iuran/Jenis')
            ->where('can.create_type', false)
            ->where('can.propose_rate', false)
            ->where('nav.items', fn ($items) => in_array('iuran.jenis', $items->all(), true))
            ->where('counts.tarif_menunggu', 1)
            ->where('dues_types.0.can.update', false)
            ->where('dues_types.0.rates.0.public_id', $draftRate->public_id)
            ->where('dues_types.0.rates.0.can.update', false)
            ->where('dues_types.0.rates.0.can.delete', false)
            ->where('dues_types.0.rates.0.can.approve', true)
            ->where('dues_types.0.rates.0.can.reject', true)
            ->where('dues_types.0.rates.1.can.approve', false)
            ->where('dues_types.0.rates.1.can.reject', false)
        );

    Date::setTestNow();
});

test('seeder cash_categories idempoten dan constraint direction ditegakkan', function () {
    $this->seed(CashCategorySeeder::class);
    $firstCount = CashCategory::query()->count();

    expect($firstCount)->toBeGreaterThan(0)
        ->and(CashCategory::query()->where('direction', CashDirection::Masuk->value)->exists())->toBeTrue()
        ->and(CashCategory::query()->where('direction', CashDirection::Keluar->value)->exists())->toBeTrue();

    // Jalankan lagi — tidak menambah duplikat
    $this->seed(CashCategorySeeder::class);
    expect(CashCategory::query()->count())->toBe($firstCount);

    // CHECK direction menolak nilai di luar masuk/keluar
    expect(fn () => DB::table('cash_categories')->insert([
        'public_id' => (string) Str::ulid(),
        'name' => 'Kategori Tidak Sah',
        'direction' => 'lainnya',
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});
