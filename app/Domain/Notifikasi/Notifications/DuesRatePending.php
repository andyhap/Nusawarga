<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Keuangan\Models\DuesRate;
use Illuminate\Notifications\Notification;

class DuesRatePending extends Notification
{
    public function __construct(
        public readonly DuesRate $duesRate,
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
        $this->duesRate->loadMissing('duesType');

        $typeName = $this->duesRate->duesType->name;
        $formattedAmount = number_format($this->duesRate->amount, 0, ',', '.');
        $effectiveMonth = $this->duesRate->effectiveMonth();

        return [
            'kind' => 'dues_rate_pending',
            'title' => 'Usulan Tarif Iuran Menunggu Persetujuan',
            'body' => "Usulan tarif {$typeName} sebesar Rp {$formattedAmount} mulai {$effectiveMonth} menunggu persetujuan Ketua RT.",
            'url' => route('pengurus.iuran.jenis.index', [], false),
            'related_type' => 'dues_rate',
            'related_public_id' => $this->duesRate->public_id,
            'status' => $this->duesRate->status->value,
        ];
    }
}
