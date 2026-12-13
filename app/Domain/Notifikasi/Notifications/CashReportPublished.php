<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Keuangan\Models\CashReport;
use Illuminate\Notifications\Notification;

class CashReportPublished extends Notification
{
    public function __construct(
        public readonly CashReport $cashReport,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $month = $this->cashReport->periodMonthString();
        $rtLabel = (string) config('nusawarga.rt_label');

        return [
            'kind' => 'cash_report_published',
            'title' => 'Laporan Kas Bulanan Telah Terbit',
            'body' => "Laporan kas {$rtLabel} periode {$month} telah disetujui Ketua RT dan dapat dilihat warga.",
            'url' => route('laporan-kas.show', ['bulan' => $month], false),
            'related_type' => 'cash_report',
            'related_public_id' => $this->cashReport->public_id,
            'status' => $this->cashReport->status->value,
        ];
    }
}
