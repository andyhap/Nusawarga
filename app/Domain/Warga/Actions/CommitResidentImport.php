<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Akun\Services\TemporaryPasswordGenerator;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\EncryptedImportStorage;
use App\Domain\Warga\Services\HouseholdDefaults;
use App\Domain\Warga\Services\IdentifierMasker;
use App\Domain\Warga\Services\ResidentImportFileReader;
use App\Domain\Warga\Services\ResidentImportSchema;
use App\Domain\Warga\Services\ResidentImportValidator;
use App\Domain\Warga\Services\ResidentImportWorkbookWriter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Tahap 2 impor: validasi ulang dan commit seluruh KK, anggota, dan akun KK
 * dalam satu transaksi atomik. Satu baris error membatalkan commit seluruhnya.
 */
final class CommitResidentImport
{
    public function __construct(
        private readonly ResidentImportFileReader $fileReader,
        private readonly ResidentImportValidator $validator,
        private readonly ResidentImportWorkbookWriter $workbookWriter,
        private readonly EncryptedImportStorage $storage,
        private readonly TemporaryPasswordGenerator $passwordGenerator,
        private readonly AuditLogger $auditLogger,
        private readonly HouseholdDefaults $householdDefaults,
    ) {}

    public function handle(
        User $actor,
        ?string $batchPublicId = null,
        ?UploadedFile $file = null,
    ): CommittedResidentImport {
        $addressDefaults = $this->householdDefaults->requireForImport();
        $batch = null;
        $sourcePathToDelete = null;

        if ($batchPublicId !== null && $batchPublicId !== '') {
            $batch = ResidentImportBatch::query()
                ->where('public_id', $batchPublicId)
                ->where('created_by', $actor->getKey())
                ->where('status', ResidentImportBatchStatus::Validated->value)
                ->first();

            if (
                $batch === null
                || $batch->source_file_path === null
                || $batch->source_expires_at === null
                || $batch->source_expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'batch_public_id' => ['Sesi validasi impor tidak ditemukan atau sudah kedaluwarsa. Silakan validasi ulang file Anda.'],
                ]);
            }

            $bytes = $this->storage->getDecrypted($batch->source_file_path);

            if ($bytes === null) {
                throw ValidationException::withMessages([
                    'batch_public_id' => ['File hasil validasi sudah tidak tersedia. Silakan unggah dan validasi ulang.'],
                ]);
            }

            /** @var 'xlsx'|'csv' $format */
            $format = $batch->file_format;
            $originalName = $batch->original_filename;
            $sourcePathToDelete = $batch->source_file_path;
        } elseif ($file !== null) {
            try {
                $inspected = $this->fileReader->inspectUploadedFile($file);
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'file' => [$e->getMessage()],
                ]);
            }

            $bytes = $inspected['bytes'];
            $format = $inspected['format'];
            $originalName = $inspected['original_name'];
        } else {
            throw ValidationException::withMessages([
                'file' => ['Pilih file impor atau lakukan validasi terlebih dahulu.'],
            ]);
        }

        try {
            $parsed = $this->fileReader->readFromBytes($bytes, $format);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'file' => [$e->getMessage()],
            ]);
        }

        $validation = $this->validator->validate(
            headers: $parsed['headers'],
            rows: $parsed['rows'],
            exceededMaxRows: $parsed['exceeded_max_rows'],
        );

        if (! $validation->valid) {
            $firstMessage = $validation->fileErrors[0]
                ?? ($validation->rowErrors !== []
                    ? sprintf('Baris %d: %s', $validation->rowErrors[0]['row_number'], $validation->rowErrors[0]['messages'][0])
                    : 'File impor memiliki kesalahan validasi.');

            throw ValidationException::withMessages([
                'file' => ['Impor dibatalkan karena masih terdapat kesalahan data. '.$firstMessage],
            ]);
        }

        $now = Date::now();
        $today = CarbonImmutable::today('Asia/Makassar');
        $billingStartMonth = $today->startOfMonth();
        $credentialToken = bin2hex(random_bytes(32));
        $credentialTokenHash = hash('sha256', $credentialToken);
        $credentialExpiresAt = $now->addMinutes(ResidentImportSchema::TOKEN_TTL_MINUTES);
        $writtenCredentialPath = null;

        try {
            $committedBatch = DB::transaction(function () use (
                $addressDefaults,
                $actor,
                $batch,
                $originalName,
                $format,
                $validation,
                $now,
                $today,
                $billingStartMonth,
                $credentialTokenHash,
                $credentialExpiresAt,
                &$writtenCredentialPath,
            ): ResidentImportBatch {
                /** @var list<array{kk_masked: string, head_name: string, address: string, username: string, temporary_password: string}> $credentials */
                $credentials = [];

                foreach ($validation->households as $householdItem) {
                    $household = Household::query()->create([
                        'kk_number' => $householdItem->kkNumber,
                        'address' => $householdItem->address,
                        'rt' => $addressDefaults['rt'],
                        'rw' => $addressDefaults['rw'],
                        'village' => $addressDefaults['village'],
                        'district' => $addressDefaults['district'],
                        'regency' => $addressDefaults['regency'],
                        'province' => $addressDefaults['province'],
                        'postal_code' => $addressDefaults['postal_code'],
                        'residency_status' => $householdItem->residencyStatus,
                        'whatsapp_number' => $householdItem->whatsappNumber,
                        'registered_on' => $today,
                        'billing_start_month' => $billingStartMonth,
                        'status' => HouseholdStatus::Aktif,
                    ]);

                    foreach ($householdItem->members as $member) {
                        Resident::query()->create([
                            'household_id' => $household->getKey(),
                            'nik' => $member->nik,
                            'full_name' => $member->fullName,
                            'birth_place' => $member->birthPlace,
                            'birth_date' => $member->birthDate,
                            'gender' => $member->gender,
                            'religion' => $member->religion,
                            'marital_status' => $member->maritalStatus,
                            'education' => $member->education,
                            'occupation' => $member->occupation,
                            'citizenship' => $member->citizenship,
                            'blood_type' => $member->bloodType,
                            'family_relationship' => $member->familyRelationship,
                            'father_name' => $member->fatherName,
                            'mother_name' => $member->motherName,
                            'status' => ResidentStatus::Aktif,
                            'status_changed_on' => null,
                        ]);
                    }

                    $temporaryPassword = $this->passwordGenerator->generate();

                    $user = User::query()->create([
                        'username' => $householdItem->username,
                        'household_id' => $household->getKey(),
                        'password' => $temporaryPassword,
                        'must_change_password' => true,
                        'is_active' => true,
                        'password_changed_at' => null,
                    ]);

                    UserRole::query()->create([
                        'user_id' => $user->getKey(),
                        'role' => Role::Warga,
                        'assigned_by' => $actor->getKey(),
                        'assigned_at' => $now,
                    ]);

                    $credentials[] = [
                        'kk_masked' => IdentifierMasker::fromLast4($household->kk_number_last4)['masked'],
                        'head_name' => $householdItem->headFullName,
                        'address' => $householdItem->address,
                        'username' => $householdItem->username,
                        'temporary_password' => $temporaryPassword,
                    ];
                }

                $credentialBytes = $this->workbookWriter->generateCredentialsBytes($credentials);
                $writtenCredentialPath = $this->storage->putEncrypted(
                    category: 'credentials',
                    extension: 'xlsx',
                    plaintextBytes: $credentialBytes,
                );

                if ($batch !== null) {
                    $batch->update([
                        'status' => ResidentImportBatchStatus::Committed,
                        'total_rows' => $validation->totalRows,
                        'households_count' => $validation->householdsCount,
                        'residents_count' => $validation->residentsCount,
                        'source_file_path' => null,
                        'source_expires_at' => null,
                        'credential_token_hash' => $credentialTokenHash,
                        'credential_file_path' => $writtenCredentialPath,
                        'credential_expires_at' => $credentialExpiresAt,
                        'committed_at' => $now,
                    ]);
                    $record = $batch->fresh() ?? $batch;
                } else {
                    $record = ResidentImportBatch::query()->create([
                        'created_by' => $actor->getKey(),
                        'original_filename' => $originalName,
                        'file_format' => $format,
                        'status' => ResidentImportBatchStatus::Committed,
                        'total_rows' => $validation->totalRows,
                        'households_count' => $validation->householdsCount,
                        'residents_count' => $validation->residentsCount,
                        'credential_token_hash' => $credentialTokenHash,
                        'credential_file_path' => $writtenCredentialPath,
                        'credential_expires_at' => $credentialExpiresAt,
                        'committed_at' => $now,
                    ]);
                }

                // Audit hanya mencatat ringkasan jumlah baris/KK/akun tanpa isi data warga maupun sandi
                $this->auditLogger->log(
                    action: 'import.committed',
                    subject: $record,
                    after: [
                        'batch_public_id' => $record->public_id,
                        'original_filename' => $record->original_filename,
                        'file_format' => $record->file_format,
                        'total_rows' => $record->total_rows,
                        'households_count' => $record->households_count,
                        'residents_count' => $record->residents_count,
                        'accounts_count' => $record->households_count,
                    ],
                    actor: $actor,
                );

                return $record;
            });
        } catch (Throwable $e) {
            if ($writtenCredentialPath !== null) {
                $this->storage->delete($writtenCredentialPath);
            }

            throw $e;
        }

        if ($sourcePathToDelete !== null) {
            $this->storage->delete($sourcePathToDelete);
        }

        return new CommittedResidentImport(
            batch: $committedBatch,
            credentialToken: $credentialToken,
            credentialExpiresAt: $credentialExpiresAt,
        );
    }
}
