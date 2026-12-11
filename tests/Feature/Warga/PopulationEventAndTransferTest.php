<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function mutationResidentPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'lahir',
        'occurred_on' => '2026-06-15',
        'note' => 'Kelahiran anak pertama',
        'nik' => '6408011234568101',
        'full_name' => 'Bayi Contoh Pertama',
        'birth_place' => 'Sangatta',
        'birth_date' => '2026-06-15',
        'gender' => 'L',
        'religion' => 'islam',
        'marital_status' => 'belum_kawin',
        'education' => 'Belum Sekolah',
        'occupation' => 'Belum Bekerja',
        'citizenship' => 'WNI',
        'blood_type' => 'O',
        'family_relationship' => 'anak',
        'father_name' => 'Ayah Contoh',
        'mother_name' => 'Ibu Contoh',
    ], $overrides);
}

test('sekretaris dapat mencatat semua jenis mutasi penduduk tanpa menghapus data', function (): void {
    asSekretaris();

    $household1 = Household::factory()->create();
    $head1 = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household1->id,
        'full_name' => 'Kepala KK Satu',
    ]);
    $wife1 = Resident::factory()->istri()->create([
        'household_id' => $household1->id,
        'full_name' => 'Istri KK Satu',
    ]);
    $child1 = Resident::factory()->create([
        'household_id' => $household1->id,
        'family_relationship' => FamilyRelationship::Anak,
        'full_name' => 'Anak KK Satu',
    ]);

    $household2 = Household::factory()->create();
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household2->id,
        'full_name' => 'Kepala KK Dua',
    ]);

    // 1. Kelahiran
    $this->post("/pengurus/kk/{$household1->public_id}/mutasi", mutationResidentPayload([
        'type' => 'lahir',
        'nik' => '6408011234568101',
        'full_name' => 'Bayi Baru Contoh',
    ]))->assertRedirect(route('pengurus.kk.show', ['household' => $household1]));

    expect(PopulationEvent::query()->where('type', PopulationEventType::Lahir)->count())->toBe(1);

    // 2. Pindah masuk
    $this->post("/pengurus/kk/{$household1->public_id}/mutasi", mutationResidentPayload([
        'type' => 'pindah_masuk',
        'nik' => '6408011234568102',
        'full_name' => 'Pendatang Baru Contoh',
        'birth_date' => '1995-01-10',
        'family_relationship' => 'famili_lain',
        'note' => 'Pindah dari Bontang',
    ]))->assertRedirect(route('pengurus.kk.show', ['household' => $household1]));

    expect(PopulationEvent::query()->where('type', PopulationEventType::PindahMasuk)->count())->toBe(1);

    // 3. Pindah KK (pecah / pindah ke KK lain)
    $this->post("/pengurus/anggota/{$child1->public_id}/mutasi", [
        'type' => 'pindah_kk',
        'occurred_on' => '2026-07-01',
        'to_household_public_id' => $household2->public_id,
        'new_family_relationship' => 'menantu',
        'note' => 'Menikah dan ikut KK baru',
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household2]));

    $child1->refresh();
    expect($child1->household_id)->toBe($household2->id)
        ->and($child1->family_relationship)->toBe(FamilyRelationship::Menantu)
        ->and($child1->status)->toBe(ResidentStatus::Aktif);

    $pindahKkEvent = PopulationEvent::query()->where('type', PopulationEventType::PindahKk)->firstOrFail();
    expect($pindahKkEvent->from_household_id)->toBe($household1->id)
        ->and($pindahKkEvent->to_household_id)->toBe($household2->id);

    // 4. Ganti kepala keluarga (kepala lama tetap aktif di KK yang sama)
    $this->post("/pengurus/anggota/{$wife1->public_id}/mutasi", [
        'type' => 'ganti_kepala',
        'occurred_on' => '2026-07-10',
        'previous_head_relationship' => 'suami',
        'note' => 'Kesepakatan keluarga',
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household1]));

    $head1->refresh();
    $wife1->refresh();
    expect($wife1->family_relationship)->toBe(FamilyRelationship::KepalaKeluarga)
        ->and($head1->family_relationship)->toBe(FamilyRelationship::Suami);

    // 5. Pindah keluar (anggota bukan kepala, tidak dihapus dari DB)
    $pendatang = Resident::query()->where('full_name', 'Pendatang Baru Contoh')->firstOrFail();
    $this->post("/pengurus/anggota/{$pendatang->public_id}/mutasi", [
        'type' => 'pindah_keluar',
        'occurred_on' => '2026-08-01',
        'note' => 'Pindah kerja ke Balikpapan',
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household1]));

    $pendatang->refresh();
    expect($pendatang->exists)->toBeTrue()
        ->and($pendatang->status)->toBe(ResidentStatus::Pindah)
        ->and($pendatang->status_changed_on?->toDateString())->toBe('2026-08-01');

    // 6. Meninggal (anggota bukan kepala, tidak dihapus dari DB)
    $this->post("/pengurus/anggota/{$head1->public_id}/mutasi", [
        'type' => 'meninggal',
        'occurred_on' => '2026-08-15',
        'note' => 'Meninggal dunia',
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household1]));

    $head1->refresh();
    expect($head1->exists)->toBeTrue()
        ->and($head1->status)->toBe(ResidentStatus::Meninggal)
        ->and($head1->status_changed_on?->toDateString())->toBe('2026-08-15');

    // Kepala aktif di KK yang masih punya anggota aktif lain tidak boleh langsung dimutasi meninggal tanpa pengalihan
    $this->post("/pengurus/anggota/{$wife1->public_id}/mutasi", [
        'type' => 'meninggal',
        'occurred_on' => '2026-08-20',
    ])->assertSessionHasErrors('type');

    // Verifikasi kontrak Pengurus/Kk/Show memuat riwayat mutasi
    $this->get("/pengurus/kk/{$household1->public_id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Show')
            ->where('can.record_mutation', true)
            ->has('population_events', 6)
        );
});

test('pengalihan akun kk normal menandai kepala lama, mengangkat kepala baru, mereset sandi, mencabut sesi, dan mencatat audit', function (): void {
    asSekretaris();

    $household = Household::factory()->create([
        'whatsapp_number' => '6281200001111',
    ]);
    $oldHead = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
        'full_name' => 'Kepala Lama Contoh',
    ]);
    $newHead = Resident::factory()->istri()->create([
        'household_id' => $household->id,
        'full_name' => 'Kepala Baru Contoh',
    ]);
    $account = User::factory()->warga()->create([
        'household_id' => $household->id,
        'username' => 'kk.lama',
        'password' => 'SandiLama123!',
        'must_change_password' => false,
    ]);

    DB::table('sessions')->insert([
        'id' => 'sess-old-head-1',
        'user_id' => $account->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    $response = $this->post("/pengurus/kk/{$household->public_id}/alihkan-akun", [
        'old_head_reason' => 'meninggal',
        'occurred_on' => '2026-09-01',
        'new_head_public_id' => $newHead->public_id,
        'whatsapp_number' => '0813-9999-8888',
        'username' => 'kk.baru',
        'note' => 'Pengalihan karena kepala keluarga wafat',
    ]);

    $response->assertRedirect(route('pengurus.kk.show', ['household' => $household]))
        ->assertSessionHas('success')
        ->assertSessionHas('secret');

    $tempPassword = (string) session('secret');

    $household->refresh();
    $oldHead->refresh();
    $newHead->refresh();
    $account->refresh();

    expect($oldHead->status)->toBe(ResidentStatus::Meninggal)
        ->and($oldHead->status_changed_on?->toDateString())->toBe('2026-09-01')
        ->and($newHead->family_relationship)->toBe(FamilyRelationship::KepalaKeluarga)
        ->and($household->whatsapp_number)->toBe('6281399998888')
        ->and($household->status)->toBe(HouseholdStatus::Aktif)
        ->and($account->username)->toBe('kk.baru')
        ->and($account->must_change_password)->toBeTrue()
        ->and(Hash::check('SandiLama123!', $account->password))->toBeFalse()
        ->and(Hash::check($tempPassword, $account->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $account->id)->count())->toBe(0);

    expect(PopulationEvent::query()->where('household_id', $household->id)->where('type', PopulationEventType::Meninggal)->exists())->toBeTrue()
        ->and(PopulationEvent::query()->where('household_id', $household->id)->where('type', PopulationEventType::GantiKepala)->exists())->toBeTrue();

    $audit = AuditLog::query()->where('action', 'account.transferred')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->after['old_head_public_id'])->toBe($oldHead->public_id)
        ->and($audit->after['new_head_public_id'])->toBe($newHead->public_id)
        ->and(json_encode($audit->after))->not->toContain($tempPassword);
});

test('pengalihan akun kk mencabut peran pengurus selain ketua pada akun kepala lama', function (): void {
    asSekretaris();

    $household = Household::factory()->create();
    $oldHead = Resident::factory()->kepalaKeluarga()->create(['household_id' => $household->id]);
    $newHead = Resident::factory()->istri()->create(['household_id' => $household->id]);
    $account = User::factory()->bendahara()->create([
        'household_id' => $household->id,
        'must_change_password' => false,
    ]);

    expect($account->hasRole(Role::Bendahara))->toBeTrue();

    $this->post("/pengurus/kk/{$household->public_id}/alihkan-akun", [
        'old_head_reason' => 'pindah',
        'occurred_on' => '2026-09-05',
        'new_head_public_id' => $newHead->public_id,
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household]));

    $account->refresh()->load('userRoles');
    $oldHead->refresh();
    $newHead->refresh();

    expect($account->roleValues())->toBe(['warga'])
        ->and($account->isBendahara())->toBeFalse()
        ->and($oldHead->status)->toBe(ResidentStatus::Pindah)
        ->and($newHead->family_relationship)->toBe(FamilyRelationship::KepalaKeluarga);

    $audit = AuditLog::query()->where('action', 'account.transferred')->latest('id')->first();
    expect($audit?->after['revoked_roles'])->toBe(['bendahara']);
});

test('pengalihan akun kk diblokir bila akun masih memegang peran ketua', function (): void {
    asSekretaris();

    $household = Household::factory()->create();
    $oldHead = Resident::factory()->kepalaKeluarga()->create(['household_id' => $household->id]);
    $newHead = Resident::factory()->istri()->create(['household_id' => $household->id]);
    $ketuaAccount = User::factory()->ketua()->create([
        'household_id' => $household->id,
        'password' => 'SandiKetua123!',
        'must_change_password' => false,
    ]);

    // Flag can.transfer_account harus false pada halaman detail
    $this->get("/pengurus/kk/{$household->public_id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Show')
            ->where('household.account.is_ketua', true)
            ->where('can.transfer_account', false)
        );

    $this->post("/pengurus/kk/{$household->public_id}/alihkan-akun", [
        'old_head_reason' => 'pindah',
        'occurred_on' => '2026-09-10',
        'new_head_public_id' => $newHead->public_id,
    ])->assertSessionHasErrors('account');

    $oldHead->refresh();
    $newHead->refresh();
    $ketuaAccount->refresh()->load('userRoles');

    expect($oldHead->status)->toBe(ResidentStatus::Aktif)
        ->and($newHead->family_relationship)->toBe(FamilyRelationship::Istri)
        ->and($ketuaAccount->isKetua())->toBeTrue()
        ->and(Hash::check('SandiKetua123!', $ketuaAccount->password))->toBeTrue();
});

test('peran selain sekretaris ditolak mencatat mutasi dan mengalihkan akun kk', function (string $role): void {
    $household = Household::factory()->create();
    $head = Resident::factory()->kepalaKeluarga()->create(['household_id' => $household->id]);
    $member = Resident::factory()->istri()->create(['household_id' => $household->id]);
    User::factory()->warga()->create(['household_id' => $household->id]);

    asRole($role);

    $this->post("/pengurus/kk/{$household->public_id}/mutasi", mutationResidentPayload())->assertForbidden();
    $this->post("/pengurus/anggota/{$member->public_id}/mutasi", [
        'type' => 'pindah_keluar',
        'occurred_on' => '2026-09-01',
    ])->assertForbidden();
    $this->post("/pengurus/kk/{$household->public_id}/alihkan-akun", [
        'old_head_reason' => 'pindah',
        'occurred_on' => '2026-09-01',
        'new_head_public_id' => $member->public_id,
    ])->assertForbidden();
})->with('roles.non_sekretaris');
