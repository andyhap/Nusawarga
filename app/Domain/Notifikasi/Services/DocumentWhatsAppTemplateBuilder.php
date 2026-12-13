<?php

namespace App\Domain\Notifikasi\Services;

use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Shared\Settings\AppSettings;

final class DocumentWhatsAppTemplateBuilder
{
    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    /**
     * Bangun template_key dan isi pesan WhatsApp untuk status yang memicu WA.
     * Mengembalikan null jika status bukan pemicu WA.
     *
     * @return array{template_key: string, body: string}|null
     */
    public function build(DocumentRequest $documentRequest, DocumentRequestStatus $status, ?string $note = null): ?array
    {
        $documentRequest->loadMissing(['documentType', 'applicant']);

        $documentTypeName = $this->scrubSensitiveIds($documentRequest->documentType->name);
        $applicantName = $this->scrubSensitiveIds($this->resolveApplicantName($documentRequest));
        $cleanNote = $this->scrubSensitiveIds(trim((string) ($note ?? $documentRequest->status_note ?? '')));

        return match ($status) {
            DocumentRequestStatus::SiapDiambil => [
                'template_key' => 'dokumen.siap_diambil',
                'body' => sprintf(
                    "%s Pengajuan %s atas nama %s:\nSIAP DIAMBIL. %s",
                    $this->prefix(),
                    $documentTypeName,
                    $applicantName,
                    $this->scrubSensitiveIds($this->settings->pickupInstructions()),
                ),
            ],
            DocumentRequestStatus::PerluPerbaikan => [
                'template_key' => 'dokumen.perlu_perbaikan',
                'body' => sprintf(
                    "%s Pengajuan %s atas nama %s\nPERLU PERBAIKAN: %s. Silakan perbaiki melalui aplikasi.",
                    $this->prefix(),
                    $documentTypeName,
                    $applicantName,
                    $cleanNote !== '' ? rtrim($cleanNote, '.') : 'Mohon periksa catatan petugas',
                ),
            ],
            DocumentRequestStatus::Ditolak => [
                'template_key' => 'dokumen.ditolak',
                'body' => sprintf(
                    "%s Pengajuan %s atas nama %s\nDITOLAK: %s.",
                    $this->prefix(),
                    $documentTypeName,
                    $applicantName,
                    $cleanNote !== '' ? rtrim($cleanNote, '.') : 'Pengajuan tidak dapat diproses',
                ),
            ],
            default => null,
        };
    }

    private function resolveApplicantName(DocumentRequest $documentRequest): string
    {
        $snapshot = $documentRequest->applicant_snapshot;

        if (is_array($snapshot) && is_string($snapshot['full_name'] ?? null) && $snapshot['full_name'] !== '') {
            return $snapshot['full_name'];
        }

        return $documentRequest->applicant->full_name;
    }

    private function scrubSensitiveIds(string $text): string
    {
        return (string) preg_replace('/(?<!\d)\d{16}(?!\d)/', '[REDACTED_ID]', $text);
    }

    private function prefix(): string
    {
        return '['.trim('Nusawarga '.config('nusawarga.rt_label')).']';
    }
}
