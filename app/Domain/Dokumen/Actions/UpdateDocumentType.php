<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateDocumentType
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   code: string,
     *   name: string,
     *   description?: string|null,
     *   attachment_policy: AttachmentPolicy|string,
     *   is_active: bool
     * }  $data
     */
    public function execute(DocumentType $documentType, array $data, User $actor): DocumentType
    {
        return DB::transaction(function () use ($documentType, $data, $actor): DocumentType {
            $before = $documentType->toAuditArray();

            $attachmentPolicy = $data['attachment_policy'] instanceof AttachmentPolicy
                ? $data['attachment_policy']
                : AttachmentPolicy::from($data['attachment_policy']);

            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $documentType->update([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'description' => $description,
                'attachment_policy' => $attachmentPolicy,
                'is_active' => $data['is_active'],
            ]);

            $documentType->refresh();

            $this->auditLogger->log(
                action: 'document_type.updated',
                subject: $documentType,
                before: $before,
                after: $documentType->toAuditArray(),
                actor: $actor,
            );

            return $documentType;
        });
    }
}
