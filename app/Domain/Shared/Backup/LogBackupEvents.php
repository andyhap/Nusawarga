<?php

namespace App\Domain\Shared\Backup;

use Illuminate\Support\Facades\Log;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\CleanupWasSuccessful;
use Spatie\Backup\Events\HealthyBackupWasFound;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

/**
 * Mencatat status dan kegagalan backup/cleanup/monitor ke channel log `backup`
 * tanpa menuliskan rahasia (password arsip, token R2, atau kredensial DB).
 */
final class LogBackupEvents
{
    public function handleBackupWasSuccessful(BackupWasSuccessful $event): void
    {
        Log::channel('backup')->info('Backup berhasil disimpan.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
        ]);
    }

    public function handleBackupHasFailed(BackupHasFailed $event): void
    {
        Log::channel('backup')->error('Backup gagal dijalankan.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
            'exception' => $event->exception::class,
            'message' => $event->exception->getMessage(),
        ]);
    }

    public function handleCleanupWasSuccessful(CleanupWasSuccessful $event): void
    {
        Log::channel('backup')->info('Pembersihan backup lama berhasil.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
        ]);
    }

    public function handleCleanupHasFailed(CleanupHasFailed $event): void
    {
        Log::channel('backup')->error('Pembersihan backup lama gagal.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
            'exception' => $event->exception::class,
            'message' => $event->exception->getMessage(),
        ]);
    }

    public function handleHealthyBackupWasFound(HealthyBackupWasFound $event): void
    {
        Log::channel('backup')->info('Pemeriksaan kesehatan backup sehat.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
        ]);
    }

    public function handleUnhealthyBackupWasFound(UnhealthyBackupWasFound $event): void
    {
        Log::channel('backup')->error('Backup tidak sehat terdeteksi saat monitor.', [
            'disk' => $event->diskName,
            'backup_name' => $event->backupName,
            'failures' => $event->failureMessages->toArray(),
        ]);
    }
}
