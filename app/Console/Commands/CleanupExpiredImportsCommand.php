<?php

namespace App\Console\Commands;

use App\Domain\Warga\Actions\CleanupExpiredImports;
use Illuminate\Console\Command;

class CleanupExpiredImportsCommand extends Command
{
    protected $signature = 'nusawarga:imports:cleanup';

    protected $description = 'Hapus file staging impor dan file kredensial impor yang sudah kedaluwarsa';

    public function handle(CleanupExpiredImports $cleanup): int
    {
        $result = $cleanup->handle();

        $this->info(sprintf(
            'Pembersihan impor selesai: %d file validasi kedaluwarsa, %d file kredensial kedaluwarsa dihapus.',
            $result['expired_staging'],
            $result['expired_credentials'],
        ));

        return self::SUCCESS;
    }
}
