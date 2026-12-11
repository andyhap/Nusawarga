<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use Inertia\Testing\AssertableInertia as Assert;

test('warga melihat kk sendiri dengan nik dan no kk termasking serta tidak bisa membuka kk lain', function (): void {
    $ownHousehold = Household::factory()->create(['kk_number' => '6408011234561111']);
    $ownHead = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $ownHousehold->id,
        'nik' => '6408011234562222',
        'full_name' => 'Kepala Sendiri',
    ]);

    $otherHousehold = Household::factory()->create(['kk_number' => '6408011234563333']);
    $otherHead = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $otherHousehold->id,
        'nik' => '6408011234564444',
        'full_name' => 'Kepala Lain',
    ]);

    asWarga(['household_id' => $ownHousehold->id]);

    $response = $this->get('/keluarga');

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Keluarga/Show')
            ->where('household.public_id', $ownHousehold->public_id)
            ->where('household.kk_number.last4', '1111')
            ->where('household.kk_number.masked', '•••• •••• •••• 1111')
            ->missing('household.id')
            ->missing('household.kk_number_encrypted')
            ->missing('household.kk_number_bidx')
            ->has('residents', 1)
            ->where('residents.0.public_id', $ownHead->public_id)
            ->where('residents.0.nik.last4', '2222')
            ->where('residents.0.nik.masked', '•••• •••• •••• 2222')
            ->where('residents.0.can.reveal_nik', true)
            ->where('residents.0.can.update', false)
            ->where('can.reveal_kk', true)
        );

    expect($response->getContent())
        ->not->toContain('6408011234561111')
        ->not->toContain('6408011234562222');

    // Warga tidak boleh melihat detail KK lain di route pengurus (404, bukan 403)
    $this->get("/pengurus/kk/{$otherHousehold->public_id}")->assertNotFound();

    // Warga boleh membuka NIK & No. KK sendiri (tercatat di audit)
    $this->postJson("/keluarga/anggota/{$ownHead->public_id}/buka-nik")
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJson([
            'value' => '6408011234562222',
            'expires_in_seconds' => 30,
        ]);

    $this->postJson('/keluarga/buka-kk')
        ->assertOk()
        ->assertJson([
            'value' => '6408011234561111',
            'expires_in_seconds' => 30,
        ]);

    // Warga membuka NIK anggota KK lain harus 404 (bukan 403)
    $this->postJson("/keluarga/anggota/{$otherHead->public_id}/buka-nik")->assertNotFound();

    // Audit log mencatat akses sensitif tanpa menyimpan NIK/No. KK utuh
    $nikAudit = AuditLog::query()->where('action', 'resident.nik_revealed')->first();
    $kkAudit = AuditLog::query()->where('action', 'household.kk_number_revealed')->first();

    expect($nikAudit)->not->toBeNull()
        ->and(json_encode($nikAudit->after))->not->toContain('6408011234562222')
        ->and($kkAudit)->not->toBeNull()
        ->and(json_encode($kkAudit->after))->not->toContain('6408011234561111');
});

test('warga tanpa household melihat keadaan kosong pada halaman keluarga', function (): void {
    asWarga(['household_id' => null]);

    $this->get('/keluarga')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Keluarga/Show')
            ->where('household', null)
            ->where('residents', [])
            ->where('can.reveal_kk', false)
        );
});

test('daftar kk per peran: sekretaris penuh, ketua hanya baca, bendahara ringkas, warga 403', function (): void {
    $household = Household::factory()->create([
        'kk_number' => '6408011234565555',
        'address' => 'Jl. Merdeka No. 10',
    ]);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
        'full_name' => 'Andi Wijaya Contoh',
    ]);

    // Warga ditolak 403
    asWarga();
    $this->get('/pengurus/kk')->assertForbidden();

    // Bendahara hanya mendapat daftar ringkas (nama kepala + alamat, tanpa No. KK/WA/detail)
    asBendahara();
    $bendaharaResp = $this->get('/pengurus/kk');
    $bendaharaResp->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Index')
            ->where('compact_mode', true)
            ->where('can.create', false)
            ->where('can.search_identity', false)
            ->has('households.data', 1)
            ->where('households.data.0.head_name', 'Andi Wijaya Contoh')
            ->where('households.data.0.address', 'Jl. Merdeka No. 10')
            ->where('households.data.0.can.view_detail', false)
            ->missing('households.data.0.kk_number')
            ->missing('households.data.0.whatsapp_number')
            ->missing('households.data.0.residency_status')
        );
    $this->get("/pengurus/kk/{$household->public_id}")->assertForbidden();

    // Ketua melihat daftar lengkap dan detail (tanpa izin ubah/tambah)
    asKetua();
    $this->get('/pengurus/kk')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Index')
            ->where('compact_mode', false)
            ->where('can.create', false)
            ->where('can.search_identity', true)
            ->where('households.data.0.kk_number.last4', '5555')
            ->where('households.data.0.can.view_detail', true)
        );
    $this->get("/pengurus/kk/{$household->public_id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Show')
            ->where('can.update_household', false)
            ->where('can.create_resident', false)
            ->where('can.reveal_kk', true)
        );

    // Sekretaris melihat daftar lengkap dan detail dengan izin ubah/tambah
    asSekretaris();
    $sekResp = $this->get("/pengurus/kk/{$household->public_id}");
    $sekResp->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Show')
            ->where('household.kk_number.masked', '•••• •••• •••• 5555')
            ->where('can.update_household', true)
            ->where('can.create_resident', true)
            ->where('can.reveal_kk', true)
        );
    expect($sekResp->getContent())->not->toContain('6408011234565555');
});

test('pencarian nama dan alamat lewat GET, sedangkan pencarian NIK dan No. KK wajib lewat POST blind index', function (): void {
    $kk1 = Household::factory()->create([
        'kk_number' => '6408011234567771',
        'address' => 'Jl. Cendana Blok A1',
    ]);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $kk1->id,
        'nik' => '6408011234568881',
        'full_name' => 'Rahmat Hidayat Contoh',
    ]);

    $kk2 = Household::factory()->create([
        'kk_number' => '6408011234567772',
        'address' => 'Jl. Mahoni Blok B2',
    ]);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $kk2->id,
        'nik' => '6408011234568882',
        'full_name' => 'Dewi Sartika Contoh',
    ]);

    asSekretaris();

    // Cari nama sebagian lewat GET
    $this->get('/pengurus/kk?q=hidayat')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('households.data', 1)
            ->where('households.data.0.public_id', $kk1->public_id)
        );

    // Cari alamat sebagian lewat GET
    $this->get('/pengurus/kk?q=mahoni')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('households.data', 1)
            ->where('households.data.0.public_id', $kk2->public_id)
        );

    // GET dengan query nik/kk_number ditolak (400), GET ke cari-identitas 405, dan q=NIK tidak mencocokkan blind index
    $this->get('/pengurus/kk?nik=6408011234568881')->assertStatus(400);
    $this->get('/pengurus/kk?kk_number=6408011234567771')->assertStatus(400);
    $this->get('/pengurus/kk/cari-identitas')->assertStatus(405);
    $this->get('/pengurus/kk?q=6408011234568881')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->has('households.data', 0));

    // POST /pengurus/kk/cari-identitas menemukan berdasarkan No. KK
    $postKk = $this->post('/pengurus/kk/cari-identitas', [
        'identity_number' => '6408 0112 3456 7771',
    ]);
    $postKk->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Index')
            ->where('identity_search.performed', true)
            ->where('identity_search.matched_by', 'kk_number')
            ->has('households.data', 1)
            ->where('households.data.0.public_id', $kk1->public_id)
        );
    expect($postKk->getContent())->not->toContain('6408011234567771');

    // POST /pengurus/kk/cari-identitas menemukan berdasarkan NIK anggota
    $postNik = $this->post('/pengurus/kk/cari-identitas', [
        'identity_number' => '6408011234568882',
    ]);
    $postNik->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Kk/Index')
            ->where('identity_search.performed', true)
            ->where('identity_search.matched_by', 'nik')
            ->has('households.data', 1)
            ->where('households.data.0.public_id', $kk2->public_id)
        );
    expect($postNik->getContent())->not->toContain('6408011234568882');

    // Bendahara dan Warga ditolak memakai cari-identitas
    asBendahara();
    $this->post('/pengurus/kk/cari-identitas', ['identity_number' => '6408011234568882'])->assertForbidden();

    asWarga();
    $this->post('/pengurus/kk/cari-identitas', ['identity_number' => '6408011234568882'])->assertForbidden();
});

test('buka-nik dan buka-kk pengurus hanya untuk sekretaris dan ketua serta tercatat di audit', function (): void {
    $household = Household::factory()->create(['kk_number' => '6408011234569991']);
    $resident = Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $household->id,
        'nik' => '6408011234569992',
    ]);

    foreach (['sekretaris', 'ketua'] as $allowedRole) {
        asRole($allowedRole);

        $this->postJson("/pengurus/anggota/{$resident->public_id}/buka-nik")
            ->assertOk()
            ->assertJson(['value' => '6408011234569992']);

        $this->postJson("/pengurus/kk/{$household->public_id}/buka-kk")
            ->assertOk()
            ->assertJson(['value' => '6408011234569991']);
    }

    expect(AuditLog::query()->where('action', 'resident.nik_revealed')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'household.kk_number_revealed')->count())->toBe(2);

    foreach (['warga', 'bendahara'] as $deniedRole) {
        asRole($deniedRole);

        $this->postJson("/pengurus/anggota/{$resident->public_id}/buka-nik")->assertForbidden();
        $this->postJson("/pengurus/kk/{$household->public_id}/buka-kk")->assertForbidden();
    }
});
