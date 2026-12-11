<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class CleanupOldNotificationsCommand extends Command
{
    protected $signature = 'nusawarga:notifications:cleanup {--days=180 : Hapus notifikasi in-app yang lebih lama dari N hari}';

    protected $description = 'Hapus notifikasi in-app yang berumur lebih dari 180 hari (integrations.md §2).';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = Date::now()->subDays($days);

        $deleted = DB::table('notifications')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Berhasil menghapus {$deleted} notifikasi berumur lebih dari {$days} hari.");

        return self::SUCCESS;
    }
}
