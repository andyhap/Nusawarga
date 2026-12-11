<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\EncryptedImportStorage;
use Illuminate\Support\Facades\Date;

/**
 * Membersihkan file staging impor dan file kredensial yang sudah kedaluwarsa
 * dari disk privat dan memperbarui status batch.
 */
final class CleanupExpiredImports
{
    public function __construct(
        private readonly EncryptedImportStorage $storage,
    ) {}

    /**
     * @return array{expired_staging: int, expired_credentials: int}
     */
    public function handle(): array
    {
        $now = Date::now();
        $expiredStaging = 0;
        $expiredCredentials = 0;

        $stagingBatches = ResidentImportBatch::query()
            ->where('status', ResidentImportBatchStatus::Validated->value)
            ->whereNotNull('source_expires_at')
            ->where('source_expires_at', '<=', $now)
            ->get();

        foreach ($stagingBatches as $batch) {
            $this->storage->delete($batch->source_file_path);

            $batch->update([
                'status' => ResidentImportBatchStatus::Expired,
                'source_file_path' => null,
            ]);

            $expiredStaging++;
        }

        $credentialBatches = ResidentImportBatch::query()
            ->whereNotNull('credential_file_path')
            ->whereNotNull('credential_expires_at')
            ->where('credential_expires_at', '<=', $now)
            ->get();

        foreach ($credentialBatches as $batch) {
            $this->storage->delete($batch->credential_file_path);

            $batch->update([
                'credential_file_path' => null,
            ]);

            $expiredCredentials++;
        }

        return [
            'expired_staging' => $expiredStaging,
            'expired_credentials' => $expiredCredentials,
        ];
    }
}
