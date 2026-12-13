<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\ResidentImportSchema;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Buat UploadedFile .xlsx dari daftar baris (baris 0 = header).
 *
 * @param  list<list<string>>  $rows
 */
function makeImportXlsx(array $rows, string $filename = 'warga-awal.xlsx'): UploadedFile
{
    $temp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
    $path = $temp.'.xlsx';
    @unlink($temp);

    $writer = new XlsxWriter;
    $writer->openToFile($path);

    foreach ($rows as $rowValues) {
        $writer->addRow(Row::fromValues($rowValues));
    }

    $writer->close();

    return new UploadedFile(
        path: $path,
        originalName: $filename,
        mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        error: null,
        test: true,
    );
}

/**
 * Buat UploadedFile .csv dari daftar baris (baris 0 = header).
 *
 * @param  list<list<string>>  $rows
 */
function makeImportCsv(array $rows, string $filename = 'warga-awal.csv', string $delimiter = ','): UploadedFile
{
    $lines = [];
    foreach ($rows as $row) {
        $escaped = array_map(static function (string $cell) use ($delimiter): string {
            if (str_contains($cell, $delimiter) || str_contains($cell, '"') || str_contains($cell, "\n")) {
                return '"'.str_replace('"', '""', $cell).'"';
            }

            return $cell;
        }, $row);
        $lines[] = implode($delimiter, $escaped);
    }

    return UploadedFile::fake()->createWithContent($filename, implode("\n", $lines));
}

/**
 * Baca isi bytes .xlsx menjadi array baris string.
 *
 * @return list<list<string>>
 */
function readXlsxBytes(string $bytes): array
{
    $temp = tempnam(sys_get_temp_dir(), 'read_xlsx_');
    $path = $temp.'.xlsx';
    @unlink($temp);
    file_put_contents($path, $bytes);

    $reader = new XlsxReader;
    $reader->open($path);

    $result = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $result[] = array_map(
                static fn ($cell): string => (string) $cell->getValue(),
                array_values($row->cells),
            );
        }
        break;
    }

    $reader->close();
    @unlink($path);

    return $result;
}

/**
 * @return list<list<string>>
 */
function validSampleImportRows(): array
{
    return [
        ResidentImportSchema::columns(),
        [
            '6408019000000001',
            'Jl. Contoh Anggrek No. 1',
            'tetap',
            '081200000011',
            '6408010101800001',
            'Budi Impor',
            'kepala_keluarga',
            'Sangatta',
            '1980-01-01',
            'L',
            'islam',
            'kawin',
            'SMA',
            'Karyawan Swasta',
            'WNI',
            'O',
            'Slamet Impor',
            'Siti Impor',
            'budi.impor',
        ],
        [
            '6408019000000001',
            '',
            '',
            '',
            '6408014202820002',
            'Ani Impor',
            'istri',
            'Samarinda',
            '1982-02-02',
            'P',
            'islam',
            'kawin',
            'D3',
            'Ibu Rumah Tangga',
            'WNI',
            'A',
            'Hendra Impor',
            'Rina Impor',
            '',
        ],
        [
            '6408019000000002',
            'Jl. Contoh Melati No. 8',
            'pendatang',
            '081300000022',
            '6408010303900003',
            'Dedi Impor',
            'kepala_keluarga',
            'Balikpapan',
            '1990-03-03',
            'L',
            'kristen',
            'belum_kawin',
            'S1',
            'Wiraswasta',
            'WNI',
            'B',
            'Agus Impor',
            'Dewi Impor',
            '',
        ],
    ];
}

test('matriks otorisasi: hanya Sekretaris yang dapat mengakses halaman dan endpoint impor', function (Role $role, bool $allowed): void {
    $actor = userWithRole($role);
    $this->actingAs($actor);

    $fakeToken = str_repeat('a', 64);

    if ($allowed) {
        $this->get('/pengurus/impor')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Pengurus/Impor/Index')
                ->where('limits.max_file_mb', 5)
                ->where('limits.max_rows', 5000)
                ->where('limits.credential_ttl_minutes', 30)
                ->where('limits.allowed_extensions', ['xlsx', 'csv'])
                ->has('columns', 19)
                ->where('template_url', route('pengurus.impor.template'))
                ->where('validation', null)
                ->where('import_result', null)
                ->where('recent_batches', []),
            );

        $templateResponse = $this->get('/pengurus/impor/templat')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        expect((string) $templateResponse->headers->get('Cache-Control'))->toContain('no-store');

        // Tanpa file → 302 validasi FormRequest (bukan 403)
        $this->post('/pengurus/impor/validasi', [])->assertSessionHasErrors('file');
        $this->post('/pengurus/impor/commit', [])->assertSessionHasErrors(['batch_public_id', 'file']);

        // Token tidak ada → 404 (bukan 403)
        $this->get("/pengurus/impor/{$fakeToken}/kredensial")->assertNotFound();
    } else {
        $this->get('/pengurus/impor')->assertForbidden();
        $this->get('/pengurus/impor/templat')->assertForbidden();
        $this->post('/pengurus/impor/validasi', [])->assertForbidden();
        $this->post('/pengurus/impor/commit', [])->assertForbidden();
        $this->get("/pengurus/impor/{$fakeToken}/kredensial")->assertForbidden();
    }
})->with([
    'warga ditolak' => [Role::Warga, false],
    'bendahara ditolak' => [Role::Bendahara, false],
    'ketua tanpa sekretaris ditolak' => [Role::Ketua, false],
    'sekretaris diizinkan' => [Role::Sekretaris, true],
]);

test('templat excel dapat diunduh dengan kolom baku dan data contoh palsu', function (): void {
    $sekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $response = $this->get('/pengurus/impor/templat')->assertOk();
    $rows = readXlsxBytes((string) $response->getContent());

    expect($rows[0])->toBe(ResidentImportSchema::columns())
        ->and(count($rows))->toBeGreaterThanOrEqual(3);
});

test('impor file xlsx valid melewati tahap validasi tanpa menulis data, commit satu transaksi, dan kredensial hanya bisa diunduh sekali', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris);
    $otherSekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $householdsBefore = Household::query()->count();
    $residentsBefore = Resident::query()->count();
    $usersBefore = User::query()->count();

    $file = makeImportXlsx(validSampleImportRows());

    // Tahap 1: Validasi dry run
    $validateResponse = $this->post('/pengurus/impor/validasi', [
        'file' => $file,
    ]);

    $batchPublicId = null;

    $validateResponse->assertOk()
        ->assertInertia(function (Assert $page) use (&$batchPublicId): void {
            $page->component('Pengurus/Impor/Index')
                ->where('validation.valid', true)
                ->where('validation.summary.total_rows', 3)
                ->where('validation.summary.valid_rows', 3)
                ->where('validation.summary.error_rows', 0)
                ->where('validation.summary.households_count', 2)
                ->where('validation.summary.residents_count', 3)
                ->where('validation.file_errors', [])
                ->where('validation.row_errors', []);

            $batchPublicId = $page->toArray()['props']['validation']['batch_public_id'];
        });

    expect($batchPublicId)->toBeString()->toHaveLength(26);

    // Tahap 1 tidak boleh menulis ke tabel warga/akun
    expect(Household::query()->count())->toBe($householdsBefore)
        ->and(Resident::query()->count())->toBe($residentsBefore)
        ->and(User::query()->count())->toBe($usersBefore);

    // File staging disimpan terenkripsi (bukan plaintext)
    $stagedBatch = ResidentImportBatch::query()->where('public_id', $batchPublicId)->firstOrFail();
    expect($stagedBatch->source_file_path)->not->toBeNull();
    $encryptedStaging = Storage::disk('local')->get((string) $stagedBatch->source_file_path);
    expect((string) $encryptedStaging)->toStartWith('v1:')
        ->not->toContain('6408019000000001')
        ->not->toContain('6408010101800001');

    // Tahap 2: Commit dalam satu transaksi
    $commitResponse = $this->post('/pengurus/impor/commit', [
        'batch_public_id' => $batchPublicId,
    ]);

    $commitResponse->assertRedirect(route('pengurus.impor.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('import_result');

    /** @var array{credential_download_url: string, households_count: int, residents_count: int, accounts_count: int} $importResult */
    $importResult = session('import_result');
    expect($importResult['households_count'])->toBe(2)
        ->and($importResult['residents_count'])->toBe(3)
        ->and($importResult['accounts_count'])->toBe(2);

    // Data warga dan akun KK tercipta
    expect(Household::query()->count())->toBe($householdsBefore + 2)
        ->and(Resident::query()->count())->toBe($residentsBefore + 3)
        ->and(User::query()->count())->toBe($usersBefore + 2);

    $budiUser = User::query()->where('username', 'budi.impor')->firstOrFail();
    $dediUser = User::query()->where('username', 'dedi.impor')->firstOrFail();

    expect($budiUser->must_change_password)->toBeTrue()
        ->and($budiUser->is_active)->toBeTrue()
        ->and($budiUser->hasRole(Role::Warga))->toBeTrue()
        ->and($budiUser->household_id)->not->toBeNull()
        ->and($dediUser->must_change_password)->toBeTrue()
        ->and($dediUser->hasRole(Role::Warga))->toBeTrue();

    // File staging sudah dihapus, file kredensial tersimpan terenkripsi
    $committedBatch = $stagedBatch->fresh();
    expect($committedBatch)->not->toBeNull()
        ->and($committedBatch->status)->toBe(ResidentImportBatchStatus::Committed)
        ->and($committedBatch->source_file_path)->toBeNull()
        ->and($committedBatch->credential_file_path)->not->toBeNull();

    $credentialPath = (string) $committedBatch->credential_file_path;
    $encryptedCreds = Storage::disk('local')->get($credentialPath);
    expect((string) $encryptedCreds)->toStartWith('v1:')
        ->not->toContain('budi.impor')
        ->not->toContain('dedi.impor');

    // Audit log mencatat ringkasan tanpa isi sensitif
    $commitAudit = AuditLog::query()->where('action', 'import.committed')->latest('id')->first();
    expect($commitAudit)->not->toBeNull()
        ->and($commitAudit->after['households_count'] ?? null)->toBe(2)
        ->and($commitAudit->after['residents_count'] ?? null)->toBe(3)
        ->and(json_encode($commitAudit->after))->not->toContain('6408010101800001')
        ->and(json_encode($commitAudit->after))->not->toContain('budi.impor');

    // Sekretaris lain tidak boleh mengunduh token milik Sekretaris pembuat impor
    $this->actingAs($otherSekretaris)
        ->get($importResult['credential_download_url'])
        ->assertNotFound();

    // Unduhan pertama oleh Sekretaris pembuat impor berhasil
    $this->actingAs($sekretaris);
    $download1 = $this->get($importResult['credential_download_url'])
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect((string) $download1->headers->get('Cache-Control'))->toContain('no-store');

    $credRows = readXlsxBytes((string) $download1->getContent());
    expect($credRows)->toHaveCount(3)
        ->and($credRows[0])->toBe(['no_kk_tersembunyi', 'nama_kepala_keluarga', 'alamat', 'username', 'kata_sandi_sementara']);

    // Sandi sementara pada file kredensial benar-benar cocok dengan hash user di DB
    $budiRow = collect(array_slice($credRows, 1))->firstWhere(3, 'budi.impor');
    expect($budiRow)->not->toBeNull()
        ->and(Hash::check((string) $budiRow[4], $budiUser->password))->toBeTrue();

    // File kredensial sudah dihapus dari disk
    expect(Storage::disk('local')->exists($credentialPath))->toBeFalse();

    // Audit unduhan tercatat
    expect(AuditLog::query()->where('action', 'import.credentials_downloaded')->exists())->toBeTrue();

    // Unduhan kedua dengan token yang sama ditolak 404
    $this->get($importResult['credential_download_url'])->assertNotFound();
});

test('impor file CSV dengan pemisah titik koma juga didukung', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $csvFile = makeImportCsv(validSampleImportRows(), 'warga-awal.csv', ';');

    $response = $this->post('/pengurus/impor/validasi', [
        'file' => $csvFile,
    ]);

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengurus/Impor/Index')
            ->where('validation.valid', true)
            ->where('validation.summary.households_count', 2)
            ->where('validation.summary.residents_count', 3),
        );
});

test('validasi menolak baris error, NIK ganda di file, NIK/KK ganda di DB, dan kepala keluarga ganda', function (): void {
    Storage::fake('local');

    $existingHousehold = Household::factory()->create([
        'kk_number' => '6408018888888888',
    ]);
    Resident::factory()->kepalaKeluarga()->create([
        'household_id' => $existingHousehold->id,
        'nik' => '6408017777777777',
    ]);

    $sekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $rows = [
        ResidentImportSchema::columns(),
        // Baris 2: No. KK dan NIK sudah ada di DB
        [
            '6408018888888888', 'Jl. Lama No. 1', 'tetap', '081200000001',
            '6408017777777777', 'Duplikat DB', 'kepala_keluarga', 'Sangatta', '1980-01-01',
            'L', 'islam', 'kawin', 'SMA', 'Swasta', 'WNI', 'O', 'Ayah', 'Ibu', 'dup.db',
        ],
        // Baris 3: KK valid baru, kepala 1
        [
            '6408019111111111', 'Jl. Baru No. 2', 'tetap', '081200000002',
            '6408011111111111', 'Kepala Satu', 'kepala_keluarga', 'Sangatta', '1981-01-01',
            'L', 'islam', 'kawin', 'SMA', 'Swasta', 'WNI', 'A', 'Ayah', 'Ibu', 'kk.baru',
        ],
        // Baris 4: NIK ganda dalam file + kepala keluarga ganda pada KK yang sama + enum salah
        [
            '6408019111111111', 'Jl. Baru No. 2', 'tetap', '081200000002',
            '6408011111111111', 'Kepala Dua', 'kepala_keluarga', 'Sangatta', '1985-05-05',
            'X', 'islam', 'kawin', 'SMA', 'Swasta', 'WNI', 'Z', 'Ayah', 'Ibu', 'kk.baru',
        ],
        // Baris 5: Format No. KK & NIK salah (bukan 16 digit)
        [
            '12345', 'Jl. Pendek No. 3', 'tidak_valid', '123',
            '999', 'Format Salah', 'istri', 'Sangatta', '2099-01-01',
            'P', 'salah', 'kawin', 'SMA', 'Swasta', 'WNI', 'O', 'Ayah', 'Ibu', 'a',
        ],
    ];

    $file = makeImportXlsx($rows, 'warga-error.xlsx');

    $response = $this->post('/pengurus/impor/validasi', [
        'file' => $file,
    ]);

    $response->assertOk()
        ->assertInertia(function (Assert $page): void {
            $page->component('Pengurus/Impor/Index')
                ->where('validation.valid', false)
                ->where('validation.batch_public_id', null)
                ->where('validation.summary.total_rows', 4);

            $rowErrors = $page->toArray()['props']['validation']['row_errors'];
            $byRow = collect($rowErrors)->keyBy('row_number');

            expect($byRow->has(2))->toBeTrue()
                ->and(implode(' ', $byRow[2]['messages']))->toContain('NIK sudah terdaftar di basis data')
                ->and(implode(' ', $byRow[2]['messages']))->toContain('No. KK sudah terdaftar di basis data')
                ->and($byRow->has(4))->toBeTrue()
                ->and(implode(' ', $byRow[4]['messages']))->toContain('NIK ganda di dalam file')
                ->and(implode(' ', $byRow[4]['messages']))->toContain('lebih dari satu kepala keluarga')
                ->and($byRow->has(5))->toBeTrue()
                ->and(implode(' ', $byRow[5]['messages']))->toContain('16 digit');

            // Pastikan NIK/No. KK mentah tidak pernah bocor ke props error
            $serialized = json_encode($rowErrors);
            expect($serialized)->not->toContain('6408018888888888')
                ->not->toContain('6408017777777777')
                ->not->toContain('6408011111111111');
        });
});

test('satu baris error membatalkan commit seluruhnya secara atomik', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $rows = validSampleImportRows();
    // Sisipkan error hanya pada baris terakhir (NIK bukan 16 digit)
    $rows[3][4] = '12345';

    $householdsBefore = Household::query()->count();
    $residentsBefore = Resident::query()->count();
    $usersBefore = User::query()->count();

    $file = makeImportXlsx($rows, 'satu-error.xlsx');

    $this->post('/pengurus/impor/commit', [
        'file' => $file,
    ])->assertSessionHasErrors('file');

    // Tidak satu pun baris (termasuk baris valid pertama) yang masuk ke DB
    expect(Household::query()->count())->toBe($householdsBefore)
        ->and(Resident::query()->count())->toBe($residentsBefore)
        ->and(User::query()->count())->toBe($usersBefore);
});

test('token kredensial kedaluwarsa setelah 30 menit dan dibersihkan scheduler', function (): void {
    Storage::fake('local');

    $sekretaris = userWithRole(Role::Sekretaris);
    $this->actingAs($sekretaris);

    $file = makeImportXlsx(validSampleImportRows());

    $this->post('/pengurus/impor/commit', [
        'file' => $file,
    ])->assertRedirect(route('pengurus.impor.index'));

    /** @var array{batch_public_id: string, credential_download_url: string} $importResult */
    $importResult = session('import_result');

    $batch = ResidentImportBatch::query()->where('public_id', $importResult['batch_public_id'])->firstOrFail();
    $credentialPath = (string) $batch->credential_file_path;
    expect(Storage::disk('local')->exists($credentialPath))->toBeTrue();

    // Maju 31 menit melewati masa berlaku 30 menit
    Date::setTestNow(Date::now()->addMinutes(31));

    try {
        // Token kedaluwarsa ditolak 404
        $this->get($importResult['credential_download_url'])->assertNotFound();

        // Scheduler membersihkan file kredensial kedaluwarsa dari disk
        $this->artisan('nusawarga:imports:cleanup')->assertSuccessful();

        expect(Storage::disk('local')->exists($credentialPath))->toBeFalse()
            ->and($batch->fresh()?->credential_file_path)->toBeNull();
    } finally {
        Date::setTestNow();
    }
});

test('KK hasil impor memakai bawaan alamat dari NUSAWARGA_DEFAULT_*', function (): void {
    Storage::fake('local');
    config()->set('nusawarga.household_defaults', [
        'rt' => '005',
        'rw' => '002',
        'village' => 'Desa Uji Dummy',
        'district' => 'Kecamatan Uji Dummy',
        'regency' => 'Kabupaten Uji Dummy',
        'province' => 'Provinsi Uji Dummy',
        'postal_code' => null,
    ]);

    $this->actingAs(userWithRole(Role::Sekretaris));
    $before = Household::query()->max('id') ?? 0;

    $this->post('/pengurus/impor/commit', [
        'file' => makeImportXlsx(validSampleImportRows()),
    ])->assertRedirect(route('pengurus.impor.index'))->assertSessionHas('success');

    $imported = Household::query()->where('id', '>', $before)->get();
    expect($imported)->toHaveCount(2);
    foreach ($imported as $household) {
        expect($household->only(['rt', 'rw', 'village', 'district', 'regency', 'province', 'postal_code']))->toBe([
            'rt' => '005',
            'rw' => '002',
            'village' => 'Desa Uji Dummy',
            'district' => 'Kecamatan Uji Dummy',
            'regency' => 'Kabupaten Uji Dummy',
            'province' => 'Provinsi Uji Dummy',
            'postal_code' => null,
        ]);
    }
});

test('impor ditolak dengan pesan jelas bila bawaan alamat KK belum diatur di env', function (): void {
    Storage::fake('local');
    config()->set('nusawarga.household_defaults.village', null);
    config()->set('nusawarga.household_defaults.province', '  ');

    $this->actingAs(userWithRole(Role::Sekretaris));
    $householdsBefore = Household::query()->count();
    $batchesBefore = ResidentImportBatch::query()->count();

    foreach (['/pengurus/impor/validasi', '/pengurus/impor/commit'] as $endpoint) {
        $this->from(route('pengurus.impor.index'))
            ->post($endpoint, ['file' => makeImportXlsx(validSampleImportRows())])
            ->assertRedirect(route('pengurus.impor.index'))
            ->assertSessionHasErrors(['file' => 'Bawaan alamat KK belum diatur di server. Isi NUSAWARGA_DEFAULT_VILLAGE, NUSAWARGA_DEFAULT_PROVINCE di .env, lalu ulangi impor.']);
    }

    expect(Household::query()->count())->toBe($householdsBefore)
        ->and(ResidentImportBatch::query()->count())->toBe($batchesBefore);
});
