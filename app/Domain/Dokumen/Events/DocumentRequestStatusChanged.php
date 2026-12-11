<?php

namespace App\Domain\Dokumen\Events;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event domain yang dipicu setelah commit setiap perubahan status pengajuan surat.
 * Dipakai oleh modul notifikasi in-app dan WhatsApp (BE-23).
 */
final class DocumentRequestStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $documentRequestId,
        public readonly string $documentRequestPublicId,
        public readonly DocumentRequestLogAction $action,
        public readonly ?DocumentRequestStatus $fromStatus,
        public readonly DocumentRequestStatus $toStatus,
        public readonly ?int $actorUserId,
        public readonly ?string $note = null,
    ) {}
}
