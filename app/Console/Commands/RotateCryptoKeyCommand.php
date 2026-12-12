<?php

namespace App\Console\Commands;

use App\Domain\Shared\Crypto\KeyRotationService;
use Illuminate\Console\Command;

class RotateCryptoKeyCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nusawarga:crypto:rotate
        {--dry-run : Periksa kolom dan file terenkripsi tanpa menulis perubahan}
        {--chunk=100 : Jumlah baris yang diproses per batch}';

    /**
     * @var string
     */
    protected $description = 'Re-enkripsi bertahap seluruh kolom dan file sensitif ke DATA_ENCRYPTION_KEY aktif.';

    public function handle(KeyRotationService $rotationService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rawChunk = $this->option('chunk');

        if (! is_numeric($rawChunk) || (int) $rawChunk < 1) {
            $this->error('Opsi --chunk harus berupa bilangan bulat positif.');

            return self::INVALID;
        }

        $chunkSize = (int) $rawChunk;

        $this->info($dryRun
            ? 'Menjalankan simulasi (dry-run) rotasi kunci enkripsi data...'
            : 'Menjalankan rotasi kunci enkripsi data secara bertahap...');

        $report = $rotationService->rotate(dryRun: $dryRun, chunkSize: $chunkSize);

        $rows = array_map(
            static fn ($target): array => [
                $target->target,
                (string) $target->rotated,
                (string) $target->skipped,
                (string) $target->missing,
                (string) $target->failed,
            ],
            $report->targets,
        );

        $this->table(
            ['Target', $dryRun ? 'Perlu dirotasi' : 'Dirotasi', 'Sudah mutakhir', 'Hilang', 'Gagal'],
            $rows,
        );

        $this->line(sprintf(
            'Kunci aktif: %s | Total %s: %d | Sudah mutakhir: %d | Hilang: %d | Gagal: %d',
            $report->keyId,
            $dryRun ? 'perlu dirotasi' : 'dirotasi',
            $report->totalRotated(),
            $report->totalSkipped(),
            $report->totalMissing(),
            $report->totalFailed(),
        ));

        if ($report->totalMissing() > 0) {
            $this->warn("Terdapat {$report->totalMissing()} file terenkripsi yang tercatat di database tetapi tidak ditemukan di penyimpanan privat.");
        }

        if ($report->hasFailures()) {
            $this->error('Rotasi kunci selesai dengan kegagalan. Jangan hapus DATA_ENCRYPTION_KEY_PREVIOUS sebelum semua kegagalan diperbaiki.');

            $printed = 0;

            foreach ($report->targets as $target) {
                foreach ($target->errors as $error) {
                    if ($printed >= 20) {
                        $this->warn('... rincian kesalahan lainnya disingkat.');
                        break 2;
                    }

                    $this->error("[{$target->target}] {$error}");
                    $printed++;
                }
            }

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->info('Simulasi selesai tanpa kegagalan. Jalankan tanpa --dry-run untuk menerapkan rotasi.');
        } else {
            $this->info('Rotasi kunci selesai. Setelah verifikasi baca ulang berhasil, DATA_ENCRYPTION_KEY_PREVIOUS dapat dihapus dari .env.');
        }

        return self::SUCCESS;
    }
}
