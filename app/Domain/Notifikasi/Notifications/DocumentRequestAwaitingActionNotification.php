<?php

namespace App\Domain\Notifikasi\Notifications;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use Illuminate\Notifications\Notification;

class DocumentRequestAwaitingActionNotification extends Notification
{
    public function __construct(
        public readonly DocumentRequest $documentRequest,
        public readonly DocumentRequestStatus $toStatus,
        public readonly DocumentRequestLogAction $action,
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

        [$title, $body] = match ($this->toStatus) {
            DocumentRequestStatus::Diajukan => $this->action === DocumentRequestLogAction::DikirimUlang
                ? [
                    'Pengajuan Surat Dikirim Ulang',
                    "Pengajuan {$documentTypeName} atas nama {$applicantName} telah diperbaiki warga dan menunggu verifikasi.",
                ]
                : [
                    'Pengajuan Surat Baru',
                    "Pengajuan {$documentTypeName} atas nama {$applicantName} menunggu verifikasi Sekretaris.",
                ],
            DocumentRequestStatus::Diverifikasi => [
                'Pengajuan Surat Menunggu Persetujuan',
                "Pengajuan {$documentTypeName} atas nama {$applicantName} telah diverifikasi dan menunggu persetujuan Ketua RT.",
            ],
            DocumentRequestStatus::Disetujui => [
                'Surat Disetujui, Siap Dicetak',
                "Pengajuan {$documentTypeName} atas nama {$applicantName} telah disetujui Ketua RT dan siap dicetak.",
            ],
            default => [
                'Pengajuan Surat Menunggu Tindakan',
                "Pengajuan {$documentTypeName} atas nama {$applicantName} memerlukan tindakan pengurus.",
            ],
        };

        return [
            'kind' => 'document_awaiting_action',
            'title' => $title,
            'body' => $body,
            'url' => route('pengurus.dokumen.show', ['documentRequest' => $this->documentRequest->public_id], false),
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
