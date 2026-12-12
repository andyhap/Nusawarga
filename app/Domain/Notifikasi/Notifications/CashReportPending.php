<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Keuangan\Models\CashReport;
use Illuminate\Notifications\Notification;

class CashReportPending extends Notification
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

        return [
            'kind' => 'cash_report_pending',
            'title' => 'Laporan Kas Bulanan Menunggu Persetujuan',
            'body' => "Laporan kas periode {$month} telah diajukan Bendahara dan menunggu persetujuan Ketua RT.",
            'url' => route('pengurus.laporan-kas.index', [], false),
            'related_type' => 'cash_report',
            'related_public_id' => $this->cashReport->public_id,
            'status' => $this->cashReport->status->value,
        ];
    }
}
