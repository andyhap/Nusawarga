<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use Illuminate\Notifications\Notification;

class DocumentRequestStatusChangedNotification extends Notification
{
    public function __construct(
        public readonly DocumentRequest $documentRequest,
        public readonly DocumentRequestStatus $toStatus,
        public readonly ?string $note = null,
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
        $this->documentRequest->loadMissing(['documentType', 'applicant']);

        $documentTypeName = $this->documentRequest->documentType->name;
        $applicantName = $this->resolveApplicantName();
        $cleanNote = $this->note !== null && trim($this->note) !== ''
            ? (string) preg_replace('/(?<!\d)\d{16}(?!\d)/', '[REDACTED_ID]', trim($this->note))
            : null;

        $title = match ($this->toStatus) {
            DocumentRequestStatus::Diverifikasi => 'Pengajuan Surat Diverifikasi',
            DocumentRequestStatus::PerluPerbaikan => 'Pengajuan Surat Perlu Perbaikan',
            DocumentRequestStatus::Disetujui => 'Pengajuan Surat Disetujui',
            DocumentRequestStatus::Ditolak => 'Pengajuan Surat Ditolak',
            DocumentRequestStatus::Dicetak => 'Surat Sedang Dicetak',
            DocumentRequestStatus::SiapDiambil => 'Surat Siap Diambil',
            DocumentRequestStatus::Diambil => 'Surat Telah Diambil',
            default => 'Status Pengajuan Surat Diperbarui',
        };

        $body = match ($this->toStatus) {
            DocumentRequestStatus::Diverifikasi => "Pengajuan {$documentTypeName} atas nama {$applicantName} telah diverifikasi Sekretaris dan menunggu persetujuan Ketua RT.",
            DocumentRequestStatus::PerluPerbaikan => $cleanNote !== null
                ? "Pengajuan {$documentTypeName} atas nama {$applicantName} perlu perbaikan: {$cleanNote}"
                : "Pengajuan {$documentTypeName} atas nama {$applicantName} perlu perbaikan.",
            DocumentRequestStatus::Disetujui => "Pengajuan {$documentTypeName} atas nama {$applicantName} telah disetujui Ketua RT.",
            DocumentRequestStatus::Ditolak => $cleanNote !== null
                ? "Pengajuan {$documentTypeName} atas nama {$applicantName} ditolak: {$cleanNote}"
                : "Pengajuan {$documentTypeName} atas nama {$applicantName} ditolak.",
            DocumentRequestStatus::Dicetak => "Surat {$documentTypeName} atas nama {$applicantName} telah dicetak dan menunggu penandaan siap diambil.",
            DocumentRequestStatus::SiapDiambil => "Surat {$documentTypeName} atas nama {$applicantName} sudah siap diambil.",
            DocumentRequestStatus::Diambil => "Surat {$documentTypeName} atas nama {$applicantName} telah ditandai diambil.",
            default => "Status pengajuan {$documentTypeName} atas nama {$applicantName} berubah menjadi {$this->toStatus->value}.",
        };

        return [
            'kind' => 'document_status_changed',
            'title' => $title,
            'body' => $body,
            'url' => route('dokumen.show', ['documentRequest' => $this->documentRequest->public_id], false),
            'related_type' => 'document_request',
            'related_public_id' => $this->documentRequest->public_id,
            'status' => $this->toStatus->value,
        ];
    }

    private function resolveApplicantName(): string
    {
        $snapshot = $this->documentRequest->applicant_snapshot;

        if (is_array($snapshot) && is_string($snapshot['full_name'] ?? null) && $snapshot['full_name'] !== '') {
            return $snapshot['full_name'];
        }

        return $this->documentRequest->applicant->full_name;
    }
}
