<?php

use Illuminate\Support\Str;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

$backupName = env('BACKUP_NAME', Str::slug((string) env('APP_NAME', 'nusawarga')));

$backupDisks = array_values(array_filter(
    array_map('trim', explode(',', (string) env('BACKUP_DISKS', 'r2_backup'))),
    static fn (string $disk): bool => $disk !== '',
));

$failureChannels = array_values(array_filter(
    array_map('trim', explode(',', (string) env('BACKUP_NOTIFICATION_CHANNELS', ''))),
    static fn (string $channel): bool => $channel !== '',
));

$mailRecipients = array_values(array_filter(
    array_map('trim', explode(',', (string) env('BACKUP_NOTIFICATION_MAIL_TO', ''))),
    static fn (string $email): bool => $email !== '',
));

if ($mailRecipients === []) {
    $failureChannels = array_values(array_filter(
        $failureChannels,
        static fn (string $channel): bool => $channel !== 'mail',
    ));
}

return [

    'backup' => [
        'name' => $backupName,

        'source' => [
            'files' => [
                /*
                 * Hanya mencadangkan file privat warga/pengurus (storage/app/private).
                 * File `.env` dan kunci enkripsi TIDAK PERNAH dimasukkan ke arsip backup
                 * (docs/system-design/security.md §2 & operations.md §6).
                 */
                'include' => [
                    storage_path('app/private'),
                ],

                'exclude' => [
                    storage_path('app/backup-temp'),
                ],

                'follow_links' => false,

                'ignore_unreadable_directories' => false,

                'relative_path' => base_path(),
            ],

            'databases' => [
                env('BACKUP_DB_CONNECTION', 'pgsql_backup'),
            ],
        ],

        'database_dump_compressor' => null,

        'database_dump_file_timestamp_format' => null,

        'database_dump_filename_base' => 'database',

        'database_dump_file_extension' => 'dump',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,

            'compression_level' => 9,

            'filename_prefix' => (string) env('BACKUP_FILENAME_PREFIX', ''),

            'disks' => $backupDisks,

            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        'password' => env('BACKUP_ARCHIVE_PASSWORD'),

        'encryption' => 'aes256',

        'verify_backup' => true,

        'tries' => 1,

        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => $failureChannels,
            UnhealthyBackupWasFoundNotification::class => $failureChannels,
            CleanupHasFailedNotification::class => $failureChannels,
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            'to' => $mailRecipients,

            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'noreply@example.com'),
                'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Nusawarga')),
            ],
        ],

        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],

        'discord' => [
            'webhook_url' => '',
            'username' => '',
            'avatar_url' => '',
        ],

        'webhook' => [
            'url' => '',
        ],
    ],

    'log_channel' => 'backup',

    'monitor_backups' => [
        [
            'name' => $backupName,
            'disks' => $backupDisks,
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => 5000,
            ],
        ],
    ],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,

        /*
         * Retensi sesuai FR-SEC-05 & docs/system-design/operations.md §6:
         * 7 harian, 4 mingguan, 1 bulanan (± 30 hari).
         */
        'default_strategy' => [
            'keep_all_backups_for_days' => 1,
            'keep_daily_backups_for_days' => 7,
            'keep_weekly_backups_for_weeks' => 4,
            'keep_monthly_backups_for_months' => 1,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ],

        'tries' => 1,

        'retry_delay' => 0,
    ],

];
