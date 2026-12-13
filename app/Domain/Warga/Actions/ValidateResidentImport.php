<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\EncryptedImportStorage;
use App\Domain\Warga\Services\HouseholdDefaults;
use App\Domain\Warga\Services\ResidentImportFileReader;
use App\Domain\Warga\Services\ResidentImportSchema;
use App\Domain\Warga\Services\ResidentImportValidator;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Tahap 1 impor: validasi seluruh baris tanpa menulis data warga/akun.
 * Jika 100% valid, file disimpan terenkripsi sementara agar bisa di-commit pada Tahap 2.
 */
final class ValidateResidentImport
{
    public function __construct(
        private readonly ResidentImportFileReader $fileReader,
        private readonly ResidentImportValidator $validator,
        private readonly EncryptedImportStorage $storage,
        private readonly HouseholdDefaults $householdDefaults,
    ) {}

    public function handle(UploadedFile $file, User $actor): ValidatedResidentImport
    {
        $this->householdDefaults->requireForImport();

        try {
            $inspected = $this->fileReader->inspectUploadedFile($file);
            $parsed = $this->fileReader->readFromBytes($inspected['bytes'], $inspected['format']);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'file' => [$e->getMessage()],
            ]);
        }

        $result = $this->validator->validate(
            headers: $parsed['headers'],
            rows: $parsed['rows'],
            exceededMaxRows: $parsed['exceeded_max_rows'],
        );

        $batch = null;

        if ($result->valid) {
            $sourcePath = $this->storage->putEncrypted(
                category: 'staging',
                extension: $inspected['format'],
                plaintextBytes: $inspected['bytes'],
            );

            $batch = ResidentImportBatch::query()->create([
                'created_by' => $actor->getKey(),
                'original_filename' => $inspected['original_name'],
                'file_format' => $inspected['format'],
                'status' => ResidentImportBatchStatus::Validated,
                'total_rows' => $result->totalRows,
                'households_count' => $result->householdsCount,
                'residents_count' => $result->residentsCount,
                'source_file_path' => $sourcePath,
                'source_expires_at' => Date::now()->addMinutes(ResidentImportSchema::TOKEN_TTL_MINUTES),
            ]);
        }

        return new ValidatedResidentImport(
            result: $result,
            originalFilename: $inspected['original_name'],
            batch: $batch,
        );
    }
}
