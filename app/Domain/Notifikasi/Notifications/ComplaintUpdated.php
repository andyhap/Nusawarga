<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Models\ComplaintUpdate;
use Illuminate\Notifications\Notification;

class ComplaintUpdated extends Notification
{
    public function __construct(
        public readonly Complaint $complaint,
        public readonly ComplaintUpdate $update,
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
        $statusLabel = $this->update->to_status->label();

        return [
            'kind' => 'complaint_updated',
            'title' => 'Status Pengaduan Diperbarui',
            'body' => "Pengaduan \"{$this->complaint->title}\" kini berstatus {$statusLabel}.",
            'url' => route('pengaduan.show', ['complaint' => $this->complaint->public_id], false),
            'related_type' => 'complaint',
            'related_public_id' => $this->complaint->public_id,
            'status' => $this->update->to_status->value,
        ];
    }
}
