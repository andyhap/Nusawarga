<?php

use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Services\ApplicantSnapshotBuilder;
use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Crypto\KeyRotationService;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\EncryptedImportStorage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function applyCryptoKeyConfig(string $currentKey, ?string $previousKey = null): void
{
    config([
        'nusawarga.crypto.data_encryption_key' => $currentKey,
        'nusawarga.crypto.data_encryption_key_previous' => $previousKey,
    ]);

    app()->forgetInstance(FieldEncrypter::class);
    app()->forgetInstance(PrivateFileStore::class);
    app()->forgetInstance(EncryptedImportStorage::class);
    app()->forgetInstance(KeyRotationService::class);
}

it('rotates all encrypted database fields and private files so everything is readable with only the new key', function (): void {
    Storage::fake('local');

    $oldKey = 'base64:'.base64_encode(random_bytes(32));
    $newKey = 'base64:'.base64_encode(random_bytes(32));
    $oldKeyId = FieldEncrypter::deriveKeyId(FieldEncrypter::parseKey($oldKey));
    $newKeyId = FieldEncrypter::deriveKeyId(FieldEncrypter::parseKey($newKey));

    applyCryptoKeyConfig($oldKey);

    $kkNumber = '6408011234560001';
    $nik = '6408016543210002';

    $household = Household::factory()->create([
        'kk_number' => $kkNumber,
    ]);

    $resident = Resident::factory()->create([
        'household_id' => $household->id,
        'nik' => $nik,
    ]);

    $actor = User::factory()->create([
        'household_id' => $household->id,
    ]);

    $documentType = DocumentType::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'code' => 'SKU-ROT',
        'name' => 'Surat Keterangan Rotasi',
        'description' => 'Uji rotasi kunci',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $snapshot = app(ApplicantSnapshotBuilder::class)->build($resident, $household);

    $documentRequest = DocumentRequest::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'household_id' => $household->id,
        'applicant_resident_id' => $resident->id,
        'document_type_id' => $documentType->id,
        'kind' => 'baru',
        'purpose' => 'Uji rotasi enkripsi snapshot',
        'field_values' => [],
        'applicant_snapshot' => $snapshot,
        'status' => 'disetujui',
    ]);

    $attachmentPlaintext = "%PDF-1.4\n%Lampiran Sensitif Uji Rotasi\n%%EOF\n";
    $attachmentUpload = UploadedFile::fake()->createWithContent('lampiran-uji.pdf', $attachmentPlaintext);
    $storedAttachment = app(PrivateFileStore::class)->store($attachmentUpload, PrivateFileUploadOptions::documentAttachment());

    $attachment = DocumentAttachment::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'request_id' => $documentRequest->id,
        'path' => $storedAttachment->path,
        'original_name' => $storedAttachment->originalName,
        'mime' => $storedAttachment->mime,
        'size_bytes' => $storedAttachment->sizeBytes,
        'sha256' => $storedAttachment->sha256,
        'is_encrypted' => true,
    ]);

    $receiptPlaintext = "%PDF-1.4\n%Nota Kas Sensitif Uji Rotasi\n%%EOF\n";
    $receiptUpload = UploadedFile::fake()->createWithContent('nota-uji.pdf', $receiptPlaintext);
    $storedReceipt = app(PrivateFileStore::class)->store($receiptUpload, PrivateFileUploadOptions::cashReceipt());

    $category = CashCategory::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'name' => 'Operasional Uji Rotasi',
        'direction' => CashDirection::Keluar,
        'is_active' => true,
    ]);

    $cashEntry = CashEntry::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'entry_date' => '2026-12-12',
        'direction' => CashDirection::Keluar,
        'amount' => 50000,
        'category_id' => $category->id,
        'description' => 'Pembelian ATK uji rotasi',
        'receipt_path' => $storedReceipt->path,
        'source' => CashEntrySource::Manual,
        'recorded_by' => $actor->id,
    ]);

    $importSourcePlaintext = "no_kk,nik,nama\n6408011234560001,6408016543210002,Warga Uji\n";
    $importCredentialPlaintext = "username,password\nkk_uji,Sementara123!\n";
    $importSourcePath = app(EncryptedImportStorage::class)->putEncrypted('staging', 'csv', $importSourcePlaintext);
    $importCredentialPath = app(EncryptedImportStorage::class)->putEncrypted('credentials', 'xlsx', $importCredentialPlaintext);

    ResidentImportBatch::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'created_by' => $actor->id,
        'original_filename' => 'warga.csv',
        'file_format' => 'csv',
        'status' => 'committed',
        'total_rows' => 1,
        'households_count' => 1,
        'residents_count' => 1,
        'source_file_path' => $importSourcePath,
        'credential_file_path' => $importCredentialPath,
    ]);

    // Audit sebelum rotasi: tidak ada plaintext tersimpan di DB maupun disk, dan semua memakai oldKeyId.
    $rawKkBefore = (string) DB::table('households')->where('id', $household->id)->value('kk_number_encrypted');
    $rawNikBefore = (string) DB::table('residents')->where('id', $resident->id)->value('nik_encrypted');
    $rawSnapshotBefore = (string) DB::table('document_requests')->where('id', $documentRequest->id)->value('applicant_snapshot');

    expect($rawKkBefore)->toStartWith("v1:{$oldKeyId}:")->not->toContain($kkNumber)
        ->and($rawNikBefore)->toStartWith("v1:{$oldKeyId}:")->not->toContain($nik)
        ->and($rawSnapshotBefore)->toContain("v1:{$oldKeyId}:")->not->toContain($kkNumber)->not->toContain($nik)
        ->and((string) Storage::disk('local')->get($attachment->path))->toStartWith("v1:{$oldKeyId}:")->not->toContain('%PDF-')
        ->and((string) Storage::disk('local')->get((string) $cashEntry->receipt_path))->toStartWith("v1:{$oldKeyId}:")->not->toContain('%PDF-')
        ->and((string) Storage::disk('local')->get($importSourcePath))->toStartWith("v1:{$oldKeyId}:")->not->toContain($nik)
        ->and((string) Storage::disk('local')->get($importCredentialPath))->toStartWith("v1:{$oldKeyId}:")->not->toContain('Sementara123!');

    // Konfigurasi kunci baru + kunci lama untuk rotasi.
    applyCryptoKeyConfig($newKey, $oldKey);

    // 1. Dry-run tidak mengubah data maupun menulis audit log rotasi.
    $dryRunExit = Artisan::call('nusawarga:crypto:rotate', ['--dry-run' => true, '--chunk' => 1]);
    expect($dryRunExit)->toBe(0)
        ->and(Artisan::output())->toContain('Total perlu dirotasi: 7')
        ->and((string) DB::table('households')->where('id', $household->id)->value('kk_number_encrypted'))->toBe($rawKkBefore)
        ->and((string) Storage::disk('local')->get($attachment->path))->toStartWith("v1:{$oldKeyId}:")
        ->and(AuditLog::query()->where('action', 'crypto.key_rotated')->exists())->toBeFalse();

    // 2. Jalankan rotasi aktual secara bertahap (chunk=1).
    $rotateExit = Artisan::call('nusawarga:crypto:rotate', ['--chunk' => 1]);
    expect($rotateExit)->toBe(0)
        ->and(Artisan::output())->toContain('Total dirotasi: 7');

    // Audit log rotasi tercatat tanpa membocorkan kunci maupun plaintext.
    $audit = AuditLog::query()->where('action', 'crypto.key_rotated')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->after['key_id'] ?? null)->toBe($newKeyId)
        ->and($audit->after['total_rotated'] ?? null)->toBe(7)
        ->and($audit->after['total_failed'] ?? null)->toBe(0)
        ->and(json_encode($audit->after))->not->toContain($kkNumber)->not->toContain($nik)->not->toContain($newKey)->not->toContain($oldKey);

    // 3. Idempoten: jalankan ulang tidak merotasi apa pun.
    $secondExit = Artisan::call('nusawarga:crypto:rotate');
    expect($secondExit)->toBe(0)
        ->and(Artisan::output())->toContain('Total dirotasi: 0');

    // 4. Hapus DATA_ENCRYPTION_KEY_PREVIOUS: semua data harus terbaca hanya dengan kunci baru.
    applyCryptoKeyConfig($newKey, null);

    $reloadedHousehold = Household::query()->findOrFail($household->id);
    $reloadedResident = Resident::query()->findOrFail($resident->id);
    $reloadedRequest = DocumentRequest::query()->findOrFail($documentRequest->id);

    $rawKkAfter = (string) DB::table('households')->where('id', $household->id)->value('kk_number_encrypted');
    $rawNikAfter = (string) DB::table('residents')->where('id', $resident->id)->value('nik_encrypted');
    $encrypter = app(FieldEncrypter::class);

    expect($rawKkAfter)->toStartWith("v1:{$newKeyId}:")
        ->and($rawNikAfter)->toStartWith("v1:{$newKeyId}:")
        ->and($reloadedHousehold->kk_number)->toBe($kkNumber)
        ->and($reloadedResident->nik)->toBe($nik)
        ->and(Household::query()->where('kk_number_bidx', app(BlindIndex::class)->compute($kkNumber))->value('id'))->toBe($household->id)
        ->and(Resident::query()->where('nik_bidx', app(BlindIndex::class)->compute($nik))->value('id'))->toBe($resident->id)
        ->and($reloadedRequest->applicant_snapshot['nik_encrypted'] ?? '')->toStartWith("v1:{$newKeyId}:")
        ->and($reloadedRequest->applicant_snapshot['kk_number_encrypted'] ?? '')->toStartWith("v1:{$newKeyId}:")
        ->and($encrypter->decrypt((string) $reloadedRequest->applicant_snapshot['nik_encrypted']))->toBe($nik)
        ->and($encrypter->decrypt((string) $reloadedRequest->applicant_snapshot['kk_number_encrypted']))->toBe($kkNumber)
        ->and((string) Storage::disk('local')->get($attachment->path))->toStartWith("v1:{$newKeyId}:")
        ->and(app(PrivateFileStore::class)->read($attachment->path, encrypted: true))->toBe($attachmentPlaintext)
        ->and((string) Storage::disk('local')->get((string) $cashEntry->receipt_path))->toStartWith("v1:{$newKeyId}:")
        ->and(app(PrivateFileStore::class)->read((string) $cashEntry->receipt_path, encrypted: true))->toBe($receiptPlaintext)
        ->and((string) Storage::disk('local')->get($importSourcePath))->toStartWith("v1:{$newKeyId}:")
        ->and(app(EncryptedImportStorage::class)->getDecrypted($importSourcePath))->toBe($importSourcePlaintext)
        ->and((string) Storage::disk('local')->get($importCredentialPath))->toStartWith("v1:{$newKeyId}:")
        ->and(app(EncryptedImportStorage::class)->getDecrypted($importCredentialPath))->toBe($importCredentialPlaintext);
});

it('fails safely without corrupting data when previous key is missing', function (): void {
    $oldKey = 'base64:'.base64_encode(random_bytes(32));
    $newKey = 'base64:'.base64_encode(random_bytes(32));

    applyCryptoKeyConfig($oldKey);

    $household = Household::factory()->create([
        'kk_number' => '6408019999880003',
    ]);
    $originalCiphertext = (string) DB::table('households')->where('id', $household->id)->value('kk_number_encrypted');

    // Ganti kunci tanpa menyertakan DATA_ENCRYPTION_KEY_PREVIOUS.
    applyCryptoKeyConfig($newKey, null);

    $dryRunExit = Artisan::call('nusawarga:crypto:rotate', ['--dry-run' => true]);
    expect($dryRunExit)->toBe(1)
        ->and(Artisan::output())->toContain('Gagal: 1');

    $rotateExit = Artisan::call('nusawarga:crypto:rotate');
    expect($rotateExit)->toBe(1)
        ->and((string) DB::table('households')->where('id', $household->id)->value('kk_number_encrypted'))->toBe($originalCiphertext);
});

it('rejects invalid chunk size option', function (): void {
    $exitCode = Artisan::call('nusawarga:crypto:rotate', ['--chunk' => 0]);

    expect($exitCode)->toBe(2)
        ->and(Artisan::output())->toContain('--chunk');
});

it('reports missing encrypted files on disk without crashing', function (): void {
    Storage::fake('local');

    $oldKey = 'base64:'.base64_encode(random_bytes(32));
    $newKey = 'base64:'.base64_encode(random_bytes(32));

    applyCryptoKeyConfig($oldKey);

    $household = Household::factory()->create();
    $resident = Resident::factory()->create(['household_id' => $household->id]);
    $documentType = DocumentType::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'code' => 'SKU-MISS',
        'name' => 'Surat Hilang',
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $documentRequest = DocumentRequest::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'household_id' => $household->id,
        'applicant_resident_id' => $resident->id,
        'document_type_id' => $documentType->id,
        'kind' => 'baru',
        'purpose' => 'Uji file hilang',
        'field_values' => [],
        'status' => 'diajukan',
    ]);

    DocumentAttachment::query()->create([
        'public_id' => strtolower((string) Str::ulid()),
        'request_id' => $documentRequest->id,
        'path' => 'lampiran/2026/12/file-tidak-ada.pdf',
        'original_name' => 'hilang.pdf',
        'mime' => 'application/pdf',
        'size_bytes' => 128,
        'sha256' => str_repeat('a', 64),
        'is_encrypted' => true,
    ]);

    applyCryptoKeyConfig($newKey, $oldKey);

    $exitCode = Artisan::call('nusawarga:crypto:rotate');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Hilang: 1');
});
