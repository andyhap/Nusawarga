<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validHouseholdPayload(array $overrides = []): array
{
    $base = [
        'kk_number' => '6408011234560001',
        'address' => 'Jl. Yos Sudarso Gang Mawar No. 12',
        'rt' => '066',
        'rw' => '001',
        'village' => 'Sangatta Utara',
        'district' => 'Sangatta Utara',
        'regency' => 'Kutai Timur',
        'province' => 'Kalimantan Timur',
        'postal_code' => '75611',
        'residency_status' => 'tetap',
        'whatsapp_number' => '0812-3456-7890',
        'registered_on' => '2026-02-15',
        'username' => 'kk.budi.santoso',
        'head' => [
            'nik' => '6408011234569001',
            'full_name' => 'Budi Santoso Contoh',
            'birth_place' => 'Sangatta',
            'birth_date' => '1985-04-10',
            'gender' => 'L',
            'religion' => 'islam',
            'marital_status' => 'kawin',
            'education' => 'SLTA/Sederajat',
            'occupation' => 'Karyawan Swasta',
            'citizenship' => 'WNI',
            'blood_type' => 'O',
            'father_name' => 'Ayah Budi Contoh',
            'mother_name' => 'Ibu Budi Contoh',
        ],
    ];

    return array_replace_recursive($base, $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validResidentPayload(array $overrides = []): array
{
    return array_merge([
        'nik' => '6408011234569002',
        'full_name' => 'Siti Aminah Contoh',
        'birth_place' => 'Samarinda',
        'birth_date' => '1988-08-17',
        'gender' => 'P',
        'religion' => 'islam',
        'marital_status' => 'kawin',
        'education' => 'S1',
        'occupation' => 'Ibu Rumah Tangga',
        'citizenship' => 'WNI',
        'blood_type' => 'A',
        'family_relationship' => 'istri',
        'father_name' => 'Ayah Siti Contoh',
        'mother_name' => 'Ibu Siti Contoh',
    ], $overrides);
}

test('sekretaris dapat membuat KK sekaligus kepala keluarga dan akun KK dengan enkripsi dan audit', function (): void {
    asSekretaris();

    $payload = validHouseholdPayload();

    $response = $this->post('/pengurus/kk', $payload);

    $household = Household::query()->firstOrFail();
    $head = Resident::query()->where('household_id', $household->id)->firstOrFail();
    $account = User::query()->where('household_id', $household->id)->firstOrFail();

    $response->assertRedirect(route('pengurus.kk.show', ['household' => $household]))
        ->assertSessionHas('success')
        ->assertSessionHas('secret');

    expect($household->kk_number)->toBe('6408011234560001')
        ->and($household->kk_number_last4)->toBe('0001')
        ->and($household->whatsapp_number)->toBe('6281234567890')
        ->and($household->billing_start_month->toDateString())->toBe('2026-02-01')
        ->and($head->nik)->toBe('6408011234569001')
        ->and($head->nik_last4)->toBe('9001')
        ->and($head->family_relationship)->toBe(FamilyRelationship::KepalaKeluarga)
        ->and($account->username)->toBe('kk.budi.santoso')
        ->and($account->must_change_password)->toBeTrue()
        ->and($account->displayName())->toBe('Budi Santoso Contoh');

    // Pastikan tidak ada plaintext No. KK atau NIK di kolom database mentah
    $rawHousehold = DB::table('households')->where('id', $household->id)->first();
    $rawResident = DB::table('residents')->where('id', $head->id)->first();

    expect($rawHousehold->kk_number_encrypted)->not->toContain('6408011234560001')
        ->and($rawHousehold->kk_number_encrypted)->toStartWith('v1:')
        ->and($rawResident->nik_encrypted)->not->toContain('6408011234569001')
        ->and($rawResident->nik_encrypted)->toStartWith('v1:');

    // Pastikan audit log tercatat tanpa membocorkan NIK/No. KK utuh
    $householdAudit = AuditLog::query()->where('action', 'household.created')->first();
    $residentAudit = AuditLog::query()->where('action', 'resident.created')->first();

    expect($householdAudit)->not->toBeNull()
        ->and(json_encode($householdAudit->after))->not->toContain('6408011234560001')
        ->and($residentAudit)->not->toBeNull()
        ->and(json_encode($residentAudit->after))->not->toContain('6408011234569001');
});

test('no kk ganda dan nik ganda lintas kk ditolak', function (): void {
    asSekretaris();

    $existingHousehold = Household::factory()->create(['kk_number' => '6408011234560010']);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $existingHousehold->id,
        'nik' => '6408011234569010',
    ]);

    // No. KK ganda saat membuat KK baru
    $this->post('/pengurus/kk', validHouseholdPayload([
        'kk_number' => '6408011234560010',
        'username' => 'kk.ganda.satu',
        'head' => ['nik' => '6408011234569099'],
    ]))->assertSessionHasErrors('kk_number');

    // NIK ganda lintas KK saat membuat KK baru
    $this->post('/pengurus/kk', validHouseholdPayload([
        'kk_number' => '6408011234560011',
        'username' => 'kk.ganda.dua',
        'head' => ['nik' => '6408011234569010'],
    ]))->assertSessionHasErrors('head.nik');

    // NIK ganda lintas KK saat menambah anggota ke KK lain
    $otherHousehold = Household::factory()->create(['kk_number' => '6408011234560012']);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $otherHousehold->id,
        'nik' => '6408011234569012',
    ]);

    $this->post("/pengurus/kk/{$otherHousehold->public_id}/anggota", validResidentPayload([
        'nik' => '6408011234569010',
    ]))->assertSessionHasErrors('nik');
});

test('satu kk hanya boleh memiliki tepat satu kepala keluarga aktif di aplikasi dan database', function (): void {
    asSekretaris();

    $household = Household::factory()->create();
    $head = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
    ]);
    $spouse = Resident::factory()->istri()->create([
        'household_id' => $household->id,
    ]);

    // Tambah kepala keluarga kedua ditolak
    $this->post("/pengurus/kk/{$household->public_id}/anggota", validResidentPayload([
        'nik' => '6408011234569055',
        'family_relationship' => 'kepala_keluarga',
    ]))->assertSessionHasErrors('family_relationship');

    // Ubah istri menjadi kepala keluarga saat masih ada kepala aktif ditolak
    $this->put("/pengurus/anggota/{$spouse->public_id}", validResidentPayload([
        'nik' => '',
        'family_relationship' => 'kepala_keluarga',
    ]))->assertSessionHasErrors('family_relationship');

    // Turunkan satu-satunya kepala keluarga aktif pada KK aktif ditolak
    $this->put("/pengurus/anggota/{$head->public_id}", validResidentPayload([
        'nik' => '',
        'family_relationship' => 'anak',
    ]))->assertSessionHasErrors('family_relationship');

    // Constraint partial unique di PostgreSQL juga menolak langsung jika bypass Action
    expect(fn () => Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
    ]))->toThrow(QueryException::class);
});

test('sekretaris dapat mengubah data kk dan anggota dengan audit before dan after', function (): void {
    asSekretaris();

    $household = Household::factory()->create([
        'address' => 'Jl. Lama No. 1',
    ]);
    $head = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
        'full_name' => 'Nama Lama Contoh',
    ]);

    $this->put("/pengurus/kk/{$household->public_id}", [
        'address' => 'Jl. Baru No. 99',
        'rt' => '066',
        'rw' => '002',
        'village' => 'Sangatta Utara',
        'district' => 'Sangatta Utara',
        'regency' => 'Kutai Timur',
        'province' => 'Kalimantan Timur',
        'postal_code' => '75611',
        'residency_status' => 'pendatang',
        'whatsapp_number' => '081355556666',
        'registered_on' => '2026-03-01',
        'status' => 'aktif',
    ])->assertRedirect(route('pengurus.kk.show', ['household' => $household]));

    $household->refresh();
    expect($household->address)->toBe('Jl. Baru No. 99')
        ->and($household->whatsapp_number)->toBe('6281355556666');

    $kkAudit = AuditLog::query()->where('action', 'household.updated')->latest('id')->first();
    expect($kkAudit)->not->toBeNull()
        ->and($kkAudit->before['address'])->toBe('Jl. Lama No. 1')
        ->and($kkAudit->after['address'])->toBe('Jl. Baru No. 99');

    // Tambah anggota baru
    $this->post("/pengurus/kk/{$household->public_id}/anggota", validResidentPayload())
        ->assertRedirect(route('pengurus.kk.show', ['household' => $household]));

    $added = Resident::query()->where('household_id', $household->id)->where('id', '!=', $head->id)->firstOrFail();

    // Ubah anggota
    $this->put("/pengurus/anggota/{$added->public_id}", validResidentPayload([
        'nik' => '',
        'full_name' => 'Siti Aminah Diperbarui',
        'occupation' => 'Wiraswasta',
    ]))->assertRedirect(route('pengurus.kk.show', ['household' => $household]));

    $added->refresh();
    expect($added->full_name)->toBe('Siti Aminah Diperbarui')
        ->and($added->occupation)->toBe('Wiraswasta');

    $resAudit = AuditLog::query()->where('action', 'resident.updated')->latest('id')->first();
    expect($resAudit)->not->toBeNull()
        ->and($resAudit->before['full_name'])->toBe('Siti Aminah Contoh')
        ->and($resAudit->after['full_name'])->toBe('Siti Aminah Diperbarui');
});

test('peran selain sekretaris ditolak mengubah atau menambah kk dan anggota', function (string $role): void {
    $household = Household::factory()->create();
    $resident = Resident::factory()->kepalaKeluarga()->create(['household_id' => $household->id]);

    asRole($role);

    $this->post('/pengurus/kk', validHouseholdPayload())->assertForbidden();
    $this->put("/pengurus/kk/{$household->public_id}", [
        'address' => 'Jl. Tidak Sah',
        'rt' => '066',
        'rw' => '001',
        'village' => 'Sangatta Utara',
        'district' => 'Sangatta Utara',
        'regency' => 'Kutai Timur',
        'province' => 'Kalimantan Timur',
        'residency_status' => 'tetap',
        'registered_on' => '2026-01-15',
    ])->assertForbidden();
    $this->post("/pengurus/kk/{$household->public_id}/anggota", validResidentPayload())->assertForbidden();
    $this->put("/pengurus/anggota/{$resident->public_id}", validResidentPayload(['nik' => '']))->assertForbidden();
})->with('roles.non_sekretaris');

test('form tambah KK menerima bawaan alamat dari NUSAWARGA_DEFAULT_* lewat props', function (): void {
    config()->set('nusawarga.household_defaults', [
        'rt' => '005',
        'rw' => '002',
        'village' => 'Desa Uji Dummy',
        'district' => 'Kecamatan Uji Dummy',
        'regency' => 'Kabupaten Uji Dummy',
        'province' => 'Provinsi Uji Dummy',
        'postal_code' => '',
    ]);

    asSekretaris();

    $this->get(route('pengurus.kk.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Kk/Index')
            ->where('household_defaults', [
                'rt' => '005',
                'rw' => '002',
                'village' => 'Desa Uji Dummy',
                'district' => 'Kecamatan Uji Dummy',
                'regency' => 'Kabupaten Uji Dummy',
                'province' => 'Provinsi Uji Dummy',
                'postal_code' => null,
            ]));
});
