<?php

namespace App\Domain\Shared\Crypto;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Warga\Services\EncryptedImportStorage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use Throwable;

/**
 * Menjalankan rotasi kunci DATA_ENCRYPTION_KEY secara bertahap (chunked)
 * pada seluruh kolom database dan file privat terenkripsi.
 *
 * BLIND_INDEX_KEY tidak dirotasi oleh layanan ini.
 */
final class KeyRotationService
{
    public const int DEFAULT_CHUNK_SIZE = 100;

    public function __construct(
        private readonly FieldEncrypter $encrypter,
        private readonly PrivateFileStore $fileStore,
        private readonly EncryptedImportStorage $importStorage,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function rotate(bool $dryRun = false, int $chunkSize = self::DEFAULT_CHUNK_SIZE): KeyRotationReport
    {
        if ($chunkSize < 1) {
            throw new InvalidArgumentException('Ukuran chunk rotasi kunci harus minimal 1.');
        }

        $targets = [
            $this->rotateEncryptedColumn(
                target: 'households.kk_number_encrypted',
                table: 'households',
                column: 'kk_number_encrypted',
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
            $this->rotateEncryptedColumn(
                target: 'residents.nik_encrypted',
                table: 'residents',
                column: 'nik_encrypted',
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
            $this->rotateDocumentRequestSnapshots(
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
            $this->rotateDocumentAttachments(
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
            $this->rotateCashReceipts(
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
            $this->rotateImportBatchFiles(
                dryRun: $dryRun,
                chunkSize: $chunkSize,
            ),
        ];

        $report = new KeyRotationReport(
            keyId: $this->encrypter->keyId(),
            dryRun: $dryRun,
            targets: $targets,
        );

        if (! $dryRun) {
            $this->auditLogger->log(
                action: 'crypto.key_rotated',
                subjectType: 'crypto_key',
                subjectId: $report->keyId,
                after: [
                    'key_id' => $report->keyId,
                    'chunk_size' => $chunkSize,
                    'total_rotated' => $report->totalRotated(),
                    'total_skipped' => $report->totalSkipped(),
                    'total_missing' => $report->totalMissing(),
                    'total_failed' => $report->totalFailed(),
                    'targets' => $report->summaryForAudit(),
                ],
            );
        }

        return $report;
    }

    private function rotateEncryptedColumn(
        string $target,
        string $table,
        string $column,
        bool $dryRun,
        int $chunkSize,
    ): KeyRotationTargetResult {
        $rotated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        DB::table($table)
            ->select(['id', $column])
            ->whereNotNull($column)
            ->orderBy('id')
            ->chunkById($chunkSize, function (Collection $rows) use (
                $table,
                $column,
                $dryRun,
                &$rotated,
                &$skipped,
                &$failed,
                &$errors,
            ): void {
                /** @var array<int, string> $updates */
                $updates = [];

                foreach ($rows as $row) {
                    $id = (int) $row->id;
                    $ciphertext = $row->{$column};

                    if (! is_string($ciphertext) || $ciphertext === '') {
                        $skipped++;

                        continue;
                    }

                    try {
                        if (! $this->encrypter->needsReencryption($ciphertext)) {
                            $skipped++;

                            continue;
                        }

                        $plaintext = $this->encrypter->decrypt($ciphertext);

                        if (! $dryRun) {
                            $updates[$id] = $this->encrypter->encrypt($plaintext);
                        }

                        $rotated++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $errors[] = "ID {$id}: {$exception->getMessage()}";
                    }
                }

                if (! $dryRun && $updates !== []) {
                    DB::transaction(function () use ($table, $column, $updates): void {
                        foreach ($updates as $id => $newCiphertext) {
                            DB::table($table)
                                ->where('id', $id)
                                ->update([$column => $newCiphertext]);
                        }
                    });
                }
            }, 'id');

        return new KeyRotationTargetResult(
            target: $target,
            rotated: $rotated,
            skipped: $skipped,
            failed: $failed,
            errors: $errors,
        );
    }

    private function rotateDocumentRequestSnapshots(bool $dryRun, int $chunkSize): KeyRotationTargetResult
    {
        $rotated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        DB::table('document_requests')
            ->select(['id', 'applicant_snapshot'])
            ->whereNotNull('applicant_snapshot')
            ->orderBy('id')
            ->chunkById($chunkSize, function (Collection $rows) use (
                $dryRun,
                &$rotated,
                &$skipped,
                &$failed,
                &$errors,
            ): void {
                /** @var array<int, string> $updates */
                $updates = [];

                foreach ($rows as $row) {
                    $id = (int) $row->id;
                    $rawSnapshot = $row->applicant_snapshot;

                    if (! is_string($rawSnapshot) || $rawSnapshot === '') {
                        $skipped++;

                        continue;
                    }

                    try {
                        $decoded = json_decode($rawSnapshot, true, 512, JSON_THROW_ON_ERROR);

                        if (! is_array($decoded)) {
                            throw new JsonException('Struktur applicant_snapshot bukan objek JSON.');
                        }

                        $changed = false;

                        foreach (['nik_encrypted', 'kk_number_encrypted'] as $field) {
                            $value = $decoded[$field] ?? null;

                            if (! is_string($value) || $value === '') {
                                continue;
                            }

                            if (! $this->encrypter->needsReencryption($value)) {
                                continue;
                            }

                            $plaintext = $this->encrypter->decrypt($value);
                            $changed = true;

                            if (! $dryRun) {
                                $decoded[$field] = $this->encrypter->encrypt($plaintext);
                            }
                        }

                        if (! $changed) {
                            $skipped++;

                            continue;
                        }

                        if (! $dryRun) {
                            $updates[$id] = json_encode($decoded, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                        }

                        $rotated++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $errors[] = "ID {$id}: {$exception->getMessage()}";
                    }
                }

                if (! $dryRun && $updates !== []) {
                    DB::transaction(function () use ($updates): void {
                        foreach ($updates as $id => $encodedSnapshot) {
                            DB::table('document_requests')
                                ->where('id', $id)
                                ->update(['applicant_snapshot' => $encodedSnapshot]);
                        }
                    });
                }
            }, 'id');

        return new KeyRotationTargetResult(
            target: 'document_requests.applicant_snapshot',
            rotated: $rotated,
            skipped: $skipped,
            failed: $failed,
            errors: $errors,
        );
    }

    private function rotateDocumentAttachments(bool $dryRun, int $chunkSize): KeyRotationTargetResult
    {
        $rotated = 0;
        $skipped = 0;
        $missing = 0;
        $failed = 0;
        $errors = [];

        DB::table('document_attachments')
            ->select(['id', 'path'])
            ->where('is_encrypted', true)
            ->orderBy('id')
            ->chunkById($chunkSize, function (Collection $rows) use (
                $dryRun,
                &$rotated,
                &$skipped,
                &$missing,
                &$failed,
                &$errors,
            ): void {
                foreach ($rows as $row) {
                    $id = (int) $row->id;
                    $path = $row->path;

                    if (! is_string($path) || $path === '') {
                        $missing++;

                        continue;
                    }

                    try {
                        $status = $this->fileStore->rotateEncryption($path, $dryRun);
                        $this->tallyFileStatus($status, $rotated, $skipped, $missing);
                    } catch (Throwable $exception) {
                        $failed++;
                        $errors[] = "ID {$id}: {$exception->getMessage()}";
                    }
                }
            }, 'id');

        return new KeyRotationTargetResult(
            target: 'document_attachments (file)',
            rotated: $rotated,
            skipped: $skipped,
            missing: $missing,
            failed: $failed,
            errors: $errors,
        );
    }

    private function rotateCashReceipts(bool $dryRun, int $chunkSize): KeyRotationTargetResult
    {
        $rotated = 0;
        $skipped = 0;
        $missing = 0;
        $failed = 0;
        $errors = [];

        DB::table('cash_entries')
            ->select(['id', 'receipt_path'])
            ->whereNotNull('receipt_path')
            ->where('receipt_path', '!=', '')
            ->orderBy('id')
            ->chunkById($chunkSize, function (Collection $rows) use (
                $dryRun,
                &$rotated,
                &$skipped,
                &$missing,
                &$failed,
                &$errors,
            ): void {
                foreach ($rows as $row) {
                    $id = (int) $row->id;
                    $path = $row->receipt_path;

                    if (! is_string($path) || $path === '') {
                        $missing++;

                        continue;
                    }

                    try {
                        $status = $this->fileStore->rotateEncryption($path, $dryRun);
                        $this->tallyFileStatus($status, $rotated, $skipped, $missing);
                    } catch (Throwable $exception) {
                        $failed++;
                        $errors[] = "ID {$id}: {$exception->getMessage()}";
                    }
                }
            }, 'id');

        return new KeyRotationTargetResult(
            target: 'cash_entries.receipt_path (file)',
            rotated: $rotated,
            skipped: $skipped,
            missing: $missing,
            failed: $failed,
            errors: $errors,
        );
    }

    private function rotateImportBatchFiles(bool $dryRun, int $chunkSize): KeyRotationTargetResult
    {
        $rotated = 0;
        $skipped = 0;
        $missing = 0;
        $failed = 0;
        $errors = [];

        DB::table('resident_import_batches')
            ->select(['id', 'source_file_path', 'credential_file_path'])
            ->where(function ($query): void {
                $query->whereNotNull('source_file_path')
                    ->orWhereNotNull('credential_file_path');
            })
            ->orderBy('id')
            ->chunkById($chunkSize, function (Collection $rows) use (
                $dryRun,
                &$rotated,
                &$skipped,
                &$missing,
                &$failed,
                &$errors,
            ): void {
                foreach ($rows as $row) {
                    $id = (int) $row->id;

                    foreach (['source_file_path', 'credential_file_path'] as $column) {
                        $path = $row->{$column};

                        if (! is_string($path) || $path === '') {
                            continue;
                        }

                        try {
                            $status = $this->importStorage->rotateEncryption($path, $dryRun);
                            $this->tallyFileStatus($status, $rotated, $skipped, $missing);
                        } catch (Throwable $exception) {
                            $failed++;
                            $errors[] = "ID {$id} ({$column}): {$exception->getMessage()}";
                        }
                    }
                }
            }, 'id');

        return new KeyRotationTargetResult(
            target: 'resident_import_batches (file)',
            rotated: $rotated,
            skipped: $skipped,
            missing: $missing,
            failed: $failed,
            errors: $errors,
        );
    }

    private function tallyFileStatus(FileRotationStatus $status, int &$rotated, int &$skipped, int &$missing): void
    {
        match ($status) {
            FileRotationStatus::Rotated => $rotated++,
            FileRotationStatus::Skipped => $skipped++,
            FileRotationStatus::Missing => $missing++,
        };
    }
}
