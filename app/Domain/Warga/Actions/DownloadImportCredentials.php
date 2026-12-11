<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\EncryptedImportStorage;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Mengunduh file kredensial hasil impor satu kali oleh Sekretaris pembuat impor,
 * dalam masa berlaku 30 menit, lalu segera menghapus file terenkripsi dari disk.
 */
final class DownloadImportCredentials
{
    public function __construct(
        private readonly EncryptedImportStorage $storage,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{bytes: string, filename: string}
     */
    public function handle(string $token, User $actor): array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new NotFoundHttpException('Tautan kredensial tidak ditemukan atau sudah kedaluwarsa.');
        }

        $tokenHash = hash('sha256', $token);
        $now = Date::now();
        $pathToDelete = null;

        /** @var array{bytes: string, filename: string} $result */
        $result = DB::transaction(function () use ($tokenHash, $actor, $now, &$pathToDelete): array {
            $batch = ResidentImportBatch::query()
                ->where('credential_token_hash', $tokenHash)
                ->where('created_by', $actor->getKey())
                ->where('status', ResidentImportBatchStatus::Committed->value)
                ->lockForUpdate()
                ->first();

            if (
                $batch === null
                || $batch->credential_downloaded_at !== null
                || $batch->credential_file_path === null
                || $batch->credential_expires_at === null
                || $batch->credential_expires_at->lessThanOrEqualTo($now)
            ) {
                throw new NotFoundHttpException('Tautan kredensial sudah dipakai atau kedaluwarsa.');
            }

            $bytes = $this->storage->getDecrypted($batch->credential_file_path);

            if ($bytes === null) {
                throw new NotFoundHttpException('File kredensial sudah tidak tersedia.');
            }

            $pathToDelete = $batch->credential_file_path;

            $batch->update([
                'credential_downloaded_at' => $now,
                'credential_file_path' => null,
            ]);

            $this->auditLogger->log(
                action: 'import.credentials_downloaded',
                subject: $batch,
                after: [
                    'batch_public_id' => $batch->public_id,
                    'accounts_count' => $batch->households_count,
                ],
                actor: $actor,
            );

            $dateSuffix = ($batch->committed_at ?? $now)->setTimezone('Asia/Makassar')->format('Ymd-His');

            return [
                'bytes' => $bytes,
                'filename' => "kredensial-impor-warga-{$dateSuffix}.xlsx",
            ];
        });

        if ($pathToDelete !== null) {
            $this->storage->delete($pathToDelete);
        }

        return $result;
    }
}
