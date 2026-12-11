<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ToggleDocumentTypeStatus
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(DocumentType $documentType, bool $isActive, User $actor): DocumentType
    {
        return DB::transaction(function () use ($documentType, $isActive, $actor): DocumentType {
            $before = $documentType->toAuditArray();

            $documentType->update([
                'is_active' => $isActive,
            ]);

            $documentType->refresh();

            $this->auditLogger->log(
                action: 'document_type.status_updated',
                subject: $documentType,
                before: $before,
                after: $documentType->toAuditArray(),
                actor: $actor,
            );

            return $documentType;
        });
    }
}
