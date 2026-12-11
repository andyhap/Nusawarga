<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Buat KK aktif beserta kepala keluarga dan akun warga yang terhubung.
 *
 * @return array{household: Household, head: Resident, user: User}
 */
function createHouseholdWithWarga(): array
{
    $household = Household::factory()->create([
        'address' => 'Jl. Yos Sudarso No. 10',
        'whatsapp_number' => '6281234567890',
    ]);

    $head = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
        'full_name' => 'Kepala Keluarga Contoh',
        'education' => 'SMA',
        'occupation' => 'Karyawan Swasta',
        'marital_status' => MaritalStatus::Kawin,
        'blood_type' => BloodType::O,
    ]);

    $user = userWithRole(Role::Warga, ['household_id' => $household->id]);

    return [
        'household' => $household,
        'head' => $head,
        'user' => $user,
    ];
}

test('warga dapat mengajukan perubahan data KK dan anggota sesuai allowlist tanpa langsung mengubah data resmi', function (): void {
    ['household' => $household, 'head' => $head, 'user' => $warga] = createHouseholdWithWarga();

    $this->actingAs($warga);

    // 1. Pengajuan level KK (alamat & nomor WA)
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => null,
        'changes' => [
            'address' => 'Jl. Yos Sudarso No. 25B',
            'whatsapp_number' => '0813-9876-5432',
        ],
        'note' => 'Pindah nomor rumah dan ganti nomor WA',
    ])->assertRedirect(route('keluarga.show'));

    // 2. Pengajuan level anggota (pendidikan, pekerjaan, status perkawinan, golongan darah)
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => $head->public_id,
        'changes' => [
            'education' => 'S1',
            'occupation' => 'Wiraswasta',
            'marital_status' => 'cerai_hidup',
            'blood_type' => 'AB',
        ],
        'note' => 'Pembaruan data terbaru',
    ])->assertRedirect(route('keluarga.show'));

    // Data resmi belum berubah selama status menunggu
    $household->refresh();
    $head->refresh();
    expect($household->address)->toBe('Jl. Yos Sudarso No. 10')
        ->and($household->whatsapp_number)->toBe('6281234567890')
        ->and($head->education)->toBe('SMA')
        ->and($head->occupation)->toBe('Karyawan Swasta')
        ->and($head->marital_status)->toBe(MaritalStatus::Kawin)
        ->and($head->blood_type)->toBe(BloodType::O);

    $householdReq = DataChangeRequest::query()
        ->where('household_id', $household->id)
        ->whereNull('resident_id')
        ->firstOrFail();

    expect($householdReq->status)->toBe(DataChangeRequestStatus::Menunggu)
        ->and($householdReq->changes)->toBe([
            'address' => 'Jl. Yos Sudarso No. 25B',
            'whatsapp_number' => '6281398765432',
        ]);

    expect(AuditLog::query()->where('action', 'data_change_request.submitted')->count())->toBe(2);

    // Kontrak Inertia Keluarga/Show mencakup pengajuan, allowlist, pending_targets, dan tanpa id numerik
    $this->get('/keluarga')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Keluarga/Show')
            ->where('allowlist.household', ['address', 'whatsapp_number'])
            ->where('allowlist.resident', ['education', 'occupation', 'marital_status', 'blood_type'])
            ->where('pending_targets.household', true)
            ->where('pending_targets.resident_public_ids', [$head->public_id])
            ->where('can.submit_change_request', true)
            ->has('change_requests', 2)
            ->has('change_requests.0', fn (Assert $item): Assert => $item
                ->has('public_id')
                ->missing('id')
                ->where('status', 'menunggu')
                ->has('changes')
                ->has('current_values')
                ->etc()));
});

test('field di luar allowlist dan lintas cakupan ditolak server dengan 422', function (array $payload): void {
    ['head' => $head, 'user' => $warga] = createHouseholdWithWarga();

    $this->actingAs($warga);

    if (($payload['use_resident'] ?? false) === true) {
        $payload['resident_public_id'] = $head->public_id;
    }
    unset($payload['use_resident']);

    $this->post('/keluarga/perubahan', $payload)
        ->assertSessionHasErrors('changes');

    expect(DataChangeRequest::query()->count())->toBe(0);
})->with([
    'nik ditolak pada anggota' => [[
        'use_resident' => true,
        'changes' => ['nik' => '6408011234569999'],
    ]],
    'full_name ditolak pada anggota' => [[
        'use_resident' => true,
        'changes' => ['full_name' => 'Nama Baru'],
    ]],
    'birth_date ditolak pada anggota' => [[
        'use_resident' => true,
        'changes' => ['birth_date' => '2000-01-01'],
    ]],
    'family_relationship ditolak pada anggota' => [[
        'use_resident' => true,
        'changes' => ['family_relationship' => 'anak'],
    ]],
    'kk_number ditolak pada KK' => [[
        'resident_public_id' => null,
        'changes' => ['kk_number' => '6408019999999999'],
    ]],
    'status ditolak pada KK' => [[
        'resident_public_id' => null,
        'changes' => ['status' => 'nonaktif'],
    ]],
    'field anggota dikirim pada level KK ditolak' => [[
        'resident_public_id' => null,
        'changes' => ['education' => 'S2'],
    ]],
    'field KK dikirim pada level anggota ditolak' => [[
        'use_resident' => true,
        'changes' => ['address' => 'Jl. Lain'],
    ]],
    'campuran field valid dan terlarang ditolak' => [[
        'use_resident' => true,
        'changes' => ['education' => 'S1', 'full_name' => 'Diselipkan'],
    ]],
    'changes kosong ditolak' => [[
        'use_resident' => true,
        'changes' => [],
    ]],
]);

test('warga tidak dapat mengajukan perubahan untuk anggota KK lain dan menerima 404', function (): void {
    ['user' => $warga1] = createHouseholdWithWarga();
    ['head' => $otherResident] = createHouseholdWithWarga();

    $this->actingAs($warga1)
        ->post('/keluarga/perubahan', [
            'resident_public_id' => $otherResident->public_id,
            'changes' => ['education' => 'S2'],
        ])
        ->assertNotFound();

    expect(DataChangeRequest::query()->count())->toBe(0);
});

test('pengajuan duplikat berstatus menunggu untuk anggota atau KK yang sama ditolak', function (): void {
    ['household' => $household, 'head' => $head, 'user' => $warga] = createHouseholdWithWarga();

    $wife = Resident::factory()->istri()->create([
        'household_id' => $household->id,
        'education' => 'D3',
        'occupation' => 'Ibu Rumah Tangga',
    ]);

    $this->actingAs($warga);

    // Pengajuan pertama untuk kepala keluarga berhasil
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => $head->public_id,
        'changes' => ['education' => 'S1'],
    ])->assertRedirect(route('keluarga.show'));

    // Pengajuan kedua untuk anggota yang sama saat masih menunggu ditolak
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => $head->public_id,
        'changes' => ['occupation' => 'PNS'],
    ])->assertSessionHasErrors('changes');

    // Anggota lain dalam KK yang sama tetap boleh mengajukan
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => $wife->public_id,
        'changes' => ['education' => 'S1'],
    ])->assertRedirect(route('keluarga.show'));

    // Pengajuan level KK pertama berhasil, kedua saat masih menunggu ditolak
    $this->post('/keluarga/perubahan', [
        'resident_public_id' => null,
        'changes' => ['address' => 'Jl. Baru No. 88'],
    ])->assertRedirect(route('keluarga.show'));

    $this->post('/keluarga/perubahan', [
        'resident_public_id' => null,
        'changes' => ['whatsapp_number' => '6281111111111'],
    ])->assertSessionHasErrors('changes');

    // Partial unique index DB juga menolak insert langsung duplikat menunggu
    expect(fn () => DataChangeRequest::query()->create([
        'household_id' => $household->id,
        'resident_id' => $head->id,
        'requested_by' => $warga->id,
        'changes' => ['occupation' => 'Dokter'],
        'status' => DataChangeRequestStatus::Menunggu,
    ]))->toThrow(QueryException::class);
});

test('sekretaris dapat melihat antrian, menyetujui (menerapkan perubahan + audit), dan menolak dengan alasan wajib', function (): void {
    ['household' => $household, 'head' => $head, 'user' => $warga] = createHouseholdWithWarga();

    $this->actingAs($warga);

    $this->post('/keluarga/perubahan', [
        'resident_public_id' => null,
        'changes' => [
            'address' => 'Jl. Pendidikan No. 7',
            'whatsapp_number' => '6285200001111',
        ],
    ])->assertRedirect();

    $this->post('/keluarga/perubahan', [
        'resident_public_id' => $head->public_id,
        'changes' => [
            'education' => 'S2',
            'occupation' => 'Dosen',
            'marital_status' => 'kawin',
            'blood_type' => 'A',
        ],
    ])->assertRedirect();

    $householdReq = DataChangeRequest::query()->whereNull('resident_id')->firstOrFail();
    $residentReq = DataChangeRequest::query()->whereNotNull('resident_id')->firstOrFail();

    $sekretaris = asSekretaris();

    // Kontrak Inertia Pengurus/Perubahan/Index + counts.perubahan_menunggu
    $this->get('/pengurus/perubahan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Perubahan/Index')
            ->where('counts.perubahan_menunggu', 2)
            ->where('filters.status', 'menunggu')
            ->has('requests.data', 2)
            ->has('requests.meta', fn (Assert $meta): Assert => $meta
                ->where('total', 2)
                ->etc())
            ->has('requests.data.0', fn (Assert $row): Assert => $row
                ->has('public_id')
                ->where('is_own_household', false)
                ->where('can.decide', true)
                ->has('changes')
                ->has('current_values')
                ->etc()));

    // Setujui pengajuan KK → alamat & WA resmi berubah dalam transaksi yang sama + audit
    $this->post("/pengurus/perubahan/{$householdReq->public_id}/putuskan", [
        'decision' => 'disetujui',
        'review_note' => 'Sesuai domisili terbaru',
    ])->assertRedirect(route('pengurus.perubahan.index'));

    $household->refresh();
    $householdReq->refresh();
    expect($household->address)->toBe('Jl. Pendidikan No. 7')
        ->and($household->whatsapp_number)->toBe('6285200001111')
        ->and($householdReq->status)->toBe(DataChangeRequestStatus::Disetujui)
        ->and($householdReq->reviewed_by)->toBe($sekretaris->id)
        ->and($householdReq->reviewed_at)->not->toBeNull();

    $approveAudit = AuditLog::query()
        ->where('action', 'data_change_request.approved')
        ->where('subject_id', (string) $householdReq->id)
        ->first();
    expect($approveAudit)->not->toBeNull()
        ->and($approveAudit?->before['target']['address'] ?? null)->toBe('Jl. Yos Sudarso No. 10')
        ->and($approveAudit?->after['target']['address'] ?? null)->toBe('Jl. Pendidikan No. 7');

    // Penolakan tanpa alasan ditolak 422
    $this->post("/pengurus/perubahan/{$residentReq->public_id}/putuskan", [
        'decision' => 'ditolak',
        'review_note' => '   ',
    ])->assertSessionHasErrors('review_note');

    // Penolakan dengan alasan berhasil, data anggota tidak berubah
    $this->post("/pengurus/perubahan/{$residentReq->public_id}/putuskan", [
        'decision' => 'ditolak',
        'review_note' => 'Harap konfirmasi ijazah terakhir ke RT',
    ])->assertRedirect(route('pengurus.perubahan.index'));

    $head->refresh();
    $residentReq->refresh();
    expect($head->education)->toBe('SMA')
        ->and($head->occupation)->toBe('Karyawan Swasta')
        ->and($residentReq->status)->toBe(DataChangeRequestStatus::Ditolak)
        ->and($residentReq->review_note)->toBe('Harap konfirmasi ijazah terakhir ke RT');

    expect(AuditLog::query()->where('action', 'data_change_request.rejected')->count())->toBe(1);

    // Pengajuan yang sudah diputuskan tidak bisa diputuskan lagi
    $this->post("/pengurus/perubahan/{$residentReq->public_id}/putuskan", [
        'decision' => 'disetujui',
    ])->assertSessionHasErrors('decision');

    // Setelah diputuskan, warga dapat mengajukan lagi untuk anggota yang sama
    $this->actingAs($warga)
        ->post('/keluarga/perubahan', [
            'resident_public_id' => $head->public_id,
            'changes' => ['blood_type' => 'B'],
        ])
        ->assertRedirect(route('keluarga.show'));

    $secondReq = DataChangeRequest::query()
        ->where('resident_id', $head->id)
        ->where('status', DataChangeRequestStatus::Menunggu->value)
        ->firstOrFail();

    // Setujui pengajuan anggota → golongan darah berubah
    $this->actingAs($sekretaris)
        ->post("/pengurus/perubahan/{$secondReq->public_id}/putuskan", [
            'decision' => 'disetujui',
        ])
        ->assertRedirect(route('pengurus.perubahan.index'));

    $head->refresh();
    expect($head->blood_type)->toBe(BloodType::B);
});

test('sekretaris tidak dapat memutuskan pengajuan perubahan KK sendiri tetapi sekretaris lain dapat memutuskannya', function (): void {
    $ownHousehold = Household::factory()->create(['address' => 'Jl. Sekretaris No. 1']);
    $ownHead = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $ownHousehold->id,
        'occupation' => 'Pegawai',
    ]);

    $sekretaris1 = userWithRoles([Role::Warga, Role::Sekretaris], ['household_id' => $ownHousehold->id]);
    $sekretaris2 = userWithRole(Role::Sekretaris);

    // Sekretaris 1 mengajukan perubahan untuk KK sendiri sebagai warga
    $this->actingAs($sekretaris1)
        ->post('/keluarga/perubahan', [
            'resident_public_id' => $ownHead->public_id,
            'changes' => ['occupation' => 'Wiraswasta'],
        ])
        ->assertRedirect(route('keluarga.show'));

    $ownRequest = DataChangeRequest::query()->firstOrFail();

    // Di halaman antrian Sekretaris 1: is_own_household = true, can.decide = false
    $this->actingAs($sekretaris1)
        ->get('/pengurus/perubahan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Perubahan/Index')
            ->where('requests.data.0.public_id', $ownRequest->public_id)
            ->where('requests.data.0.is_own_household', true)
            ->where('requests.data.0.can.decide', false));

    // Sekretaris 1 mencoba memutus KK sendiri → 403
    $this->actingAs($sekretaris1)
        ->post("/pengurus/perubahan/{$ownRequest->public_id}/putuskan", [
            'decision' => 'disetujui',
        ])
        ->assertForbidden();

    // Sekretaris 2 dapat melihat can.decide = true dan menyetujuinya
    $this->actingAs($sekretaris2)
        ->get('/pengurus/perubahan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Perubahan/Index')
            ->where('requests.data.0.is_own_household', false)
            ->where('requests.data.0.can.decide', true));

    $this->actingAs($sekretaris2)
        ->post("/pengurus/perubahan/{$ownRequest->public_id}/putuskan", [
            'decision' => 'disetujui',
        ])
        ->assertRedirect(route('pengurus.perubahan.index'));

    $ownHead->refresh();
    expect($ownHead->occupation)->toBe('Wiraswasta');
});

test('hanya sekretaris yang dapat mengakses halaman dan endpoint keputusan pengajuan perubahan', function (string $role): void {
    ['household' => $household, 'head' => $head, 'user' => $warga] = createHouseholdWithWarga();

    $changeRequest = DataChangeRequest::query()->create([
        'household_id' => $household->id,
        'resident_id' => $head->id,
        'requested_by' => $warga->id,
        'changes' => ['education' => 'S1'],
        'status' => DataChangeRequestStatus::Menunggu,
    ]);

    asRole($role);

    $this->get('/pengurus/perubahan')->assertForbidden();
    $this->post("/pengurus/perubahan/{$changeRequest->public_id}/putuskan", [
        'decision' => 'disetujui',
    ])->assertForbidden();
})->with(['warga', 'bendahara', 'ketua']);

test('pengajuan perubahan untuk anggota non-aktif ditolak dan akun tanpa KK ditolak 403', function (): void {
    ['household' => $household, 'user' => $warga] = createHouseholdWithWarga();

    $inactiveResident = Resident::factory()->create([
        'household_id' => $household->id,
        'status' => ResidentStatus::Pindah,
        'status_changed_on' => '2026-01-10',
    ]);

    $this->actingAs($warga)
        ->post('/keluarga/perubahan', [
            'resident_public_id' => $inactiveResident->public_id,
            'changes' => ['occupation' => 'Baru'],
        ])
        ->assertSessionHasErrors('resident_public_id');

    // Akun bootstrap Ketua tanpa KK tidak dapat mengajukan perubahan
    asKetua(['household_id' => null]);

    $this->post('/keluarga/perubahan', [
        'resident_public_id' => null,
        'changes' => ['address' => 'Jl. Baru'],
    ])->assertForbidden();
});
