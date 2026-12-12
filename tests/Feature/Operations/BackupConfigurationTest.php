<?php

use Illuminate\Console\Scheduling\Event as ScheduleEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Spatie\DbDumper\Databases\PostgreSql;

it('menyetel disk r2_backup, koneksi pgsql_backup, enkripsi AES-256, dan retensi FR-SEC-05', function (): void {
    $r2Disk = config('filesystems.disks.r2_backup');
    expect($r2Disk)->toBeArray()
        ->and($r2Disk['driver'])->toBe('s3')
        ->and($r2Disk['region'])->toBe('auto')
        ->and($r2Disk['use_path_style_endpoint'])->toBeTrue()
        ->and($r2Disk['throw'])->toBeTrue();

    expect(config('backup.backup.source.files.include'))->toBe([storage_path('app/private')])
        ->and(config('backup.backup.source.files.include'))->not->toContain(base_path('.env'))
        ->and(config('backup.backup.source.databases'))->toBe(['pgsql_backup'])
        ->and(config('backup.backup.database_dump_file_extension'))->toBe('dump')
        ->and(config('backup.backup.destination.disks'))->toBe(['r2_backup'])
        ->and(config('backup.backup.encryption'))->toBe('aes256')
        ->and(config('backup.backup.verify_backup'))->toBeTrue()
        ->and(config('backup.log_channel'))->toBe('backup');

    $strategy = config('backup.cleanup.default_strategy');
    expect($strategy['keep_all_backups_for_days'])->toBe(1)
        ->and($strategy['keep_daily_backups_for_days'])->toBe(7)
        ->and($strategy['keep_weekly_backups_for_weeks'])->toBe(4)
        ->and($strategy['keep_monthly_backups_for_months'])->toBe(1)
        ->and($strategy['keep_yearly_backups_for_years'])->toBe(0);
});

it('membentuk perintah pg_dump format custom tanpa owner/privileges pada koneksi pgsql_backup', function (): void {
    $dumper = DbDumperFactory::createFromConnection('pgsql_backup');

    expect($dumper)->toBeInstanceOf(PostgreSql::class);

    /** @var PostgreSql $dumper */
    $command = $dumper->getDumpCommand('/tmp/test.dump');

    expect($command)
        ->toContain('pg_dump')
        ->toContain('--format=custom --no-owner --no-privileges');
});

it('membuat arsip backup terenkripsi AES-256 yang gagal dibuka tanpa password dan tidak memuat .env', function (): void {
    $backupDiskRoot = storage_path('framework/testing/backup-disk-'.uniqid());
    $sourcePrivateDir = storage_path('framework/testing/private-source-'.uniqid());
    $tempBackupDir = storage_path('framework/testing/backup-temp-'.uniqid());

    File::ensureDirectoryExists($backupDiskRoot);
    File::ensureDirectoryExists($sourcePrivateDir.'/lampiran');
    File::ensureDirectoryExists($tempBackupDir);

    $sampleContent = 'berkas-uji-privat-tidak-asli';
    File::put($sourcePrivateDir.'/lampiran/contoh.txt', $sampleContent);

    try {
        Config::set('filesystems.disks.backup_test', [
            'driver' => 'local',
            'root' => $backupDiskRoot,
            'throw' => true,
        ]);
        Config::set('backup.backup.name', 'nusawarga-test');
        Config::set('backup.backup.source.files.include', [$sourcePrivateDir]);
        Config::set('backup.backup.source.files.relative_path', $sourcePrivateDir);
        Config::set('backup.backup.destination.disks', ['backup_test']);
        Config::set('backup.backup.temporary_directory', $tempBackupDir);
        Config::set('backup.backup.password', 'SandiBackupUji#2026!');
        Config::set('backup.backup.encryption', 'aes256');
        Config::set('backup.notifications.notifications', []);

        $this->artisan('backup:run', ['--only-files' => true, '--disable-notifications' => true])
            ->assertSuccessful();

        $files = Storage::disk('backup_test')->allFiles('nusawarga-test');
        expect($files)->toHaveCount(1);

        $zipPath = Storage::disk('backup_test')->path($files[0]);

        $zip = new ZipArchive;
        expect($zip->open($zipPath))->toBeTrue();

        $entryNames = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name)) {
                $entryNames[] = $name;
            }
        }

        expect($entryNames)->toContain('lampiran/contoh.txt');
        expect(collect($entryNames)->contains(fn (string $n): bool => str_ends_with($n, '.env')))->toBeFalse();

        // Tanpa password, konten file di dalam arsip terenkripsi tidak boleh terbaca.
        expect($zip->getFromName('lampiran/contoh.txt'))->toBeFalse();

        // Dengan password salah, tetap tidak boleh terbaca.
        $zip->setPassword('password-salah');
        expect($zip->getFromName('lampiran/contoh.txt'))->toBeFalse();

        // Dengan BACKUP_ARCHIVE_PASSWORD yang benar, konten terbaca utuh.
        $zip->setPassword('SandiBackupUji#2026!');
        expect($zip->getFromName('lampiran/contoh.txt'))->toBe($sampleContent);

        $zip->close();
    } finally {
        File::deleteDirectory($backupDiskRoot);
        File::deleteDirectory($sourcePrivateDir);
        File::deleteDirectory($tempBackupDir);
    }
});

it('mencatat kegagalan backup ke channel log backup tanpa melempar error', function (): void {
    $channelMock = Mockery::mock();
    $channelMock->shouldReceive('error')
        ->once()
        ->with('Backup gagal dijalankan.', Mockery::on(static fn (array $context): bool => $context['disk'] === 'r2_backup'
            && $context['backup_name'] === 'nusawarga'
            && $context['message'] === 'Koneksi R2 terputus'));

    Log::shouldReceive('channel')
        ->once()
        ->with('backup')
        ->andReturn($channelMock);

    Event::dispatch(new BackupHasFailed(
        new RuntimeException('Koneksi R2 terputus'),
        'r2_backup',
        'nusawarga',
    ));
});

it('mendaftarkan jadwal backup harian, pembersihan, monitor, dan pemeliharaan sesuai operations.md', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->mapWithKeys(static fn (ScheduleEvent $event): array => [
            (string) $event->command => $event->expression,
        ]);

    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'backup:run')))->toBeTrue();
    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'backup:clean')))->toBeTrue();
    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'backup:monitor')))->toBeTrue();
    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'queue:prune-failed --hours=720')))->toBeTrue();
    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'nusawarga:imports:cleanup')))->toBeTrue();
    expect($events->keys()->contains(fn (string $cmd): bool => str_contains($cmd, 'nusawarga:notifications:cleanup')))->toBeTrue();

    $runExpr = $events->first(fn (string $expr, string $cmd): bool => str_contains($cmd, 'backup:run'));
    $cleanExpr = $events->first(fn (string $expr, string $cmd): bool => str_contains($cmd, 'backup:clean'));
    $monitorExpr = $events->first(fn (string $expr, string $cmd): bool => str_contains($cmd, 'backup:monitor'));

    expect($runExpr)->toBe('0 1 * * *')
        ->and($cleanExpr)->toBe('0 2 * * *')
        ->and($monitorExpr)->toBe('30 2 * * *');
});
