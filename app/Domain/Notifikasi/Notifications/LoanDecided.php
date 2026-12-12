<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryLoan;
use Illuminate\Notifications\Notification;

class LoanDecided extends Notification
{
    public function __construct(
        public readonly InventoryLoan $loan,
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
        $itemName = $this->loan->item->name;
        $range = $this->loan->start_date->toDateString() === $this->loan->end_date->toDateString()
            ? $this->loan->start_date->toDateString()
            : "{$this->loan->start_date->toDateString()} s.d. {$this->loan->end_date->toDateString()}";

        $title = match ($this->loan->status) {
            InventoryLoanStatus::Disetujui => 'Peminjaman Inventaris Disetujui',
            InventoryLoanStatus::Ditolak => 'Peminjaman Inventaris Ditolak',
            InventoryLoanStatus::Dibatalkan => 'Peminjaman Inventaris Dibatalkan Pengurus',
            default => 'Status Peminjaman Inventaris Diperbarui',
        };

        $body = match ($this->loan->status) {
            InventoryLoanStatus::Disetujui => "Pengajuan pinjam {$this->loan->quantity} unit \"{$itemName}\" ({$range}) telah disetujui.",
            InventoryLoanStatus::Ditolak => "Pengajuan pinjam {$this->loan->quantity} unit \"{$itemName}\" ({$range}) ditolak.",
            InventoryLoanStatus::Dibatalkan => "Peminjaman {$this->loan->quantity} unit \"{$itemName}\" ({$range}) dibatalkan oleh pengurus.",
            default => "Peminjaman \"{$itemName}\" kini berstatus {$this->loan->status->label()}.",
        };

        if ($this->loan->decision_note !== null && $this->loan->decision_note !== '') {
            $body .= " Catatan: {$this->loan->decision_note}";
        }

        return [
            'kind' => 'loan_decided',
            'title' => $title,
            'body' => $body,
            'url' => route('inventaris.index', ['tab' => 'peminjaman'], false),
            'related_type' => 'inventory_loan',
            'related_public_id' => $this->loan->public_id,
            'status' => $this->loan->status->value,
        ];
    }
}
