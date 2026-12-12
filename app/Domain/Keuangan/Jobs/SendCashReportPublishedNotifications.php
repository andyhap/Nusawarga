<?php

namespace App\Domain\Keuangan\Jobs;

use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Notifikasi\Notifications\CashReportPublished;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class SendCashReportPublishedNotifications implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $cashReportId,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        /** @var CashReport|null $report */
        $report = CashReport::query()->find($this->cashReportId);

        if ($report === null || ! $report->isPublished()) {
            return;
        }

        User::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->chunkById(100, static function ($users) use ($report): void {
                Notification::send($users, new CashReportPublished($report));
            });
    }
}
