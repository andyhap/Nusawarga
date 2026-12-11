<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CancelDocumentRequest
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, DocumentRequest $documentRequest): DocumentRequest
    {
        return DB::transaction(function () use ($actor, $documentRequest): DocumentRequest {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canBeCancelledByResident()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan hanya dapat dibatalkan pada status Diajukan, Perlu Perbaikan, atau Diverifikasi.',
                ]);
            }

            $fromStatus = $locked->status;
            $before = $locked->toAuditArray();
            $now = Date::now();

            $locked->status = DocumentRequestStatus::Dibatalkan;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::Dibatalkan,
                'from_status' => $fromStatus->value,
                'to_status' => DocumentRequestStatus::Dibatalkan->value,
                'actor_id' => $actor->getKey(),
                'note' => null,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.cancelled',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $fromStatus, $actor): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::Dibatalkan,
                    fromStatus: $fromStatus,
                    toStatus: DocumentRequestStatus::Dibatalkan,
                    actorUserId: $actor->getKey(),
                ));
            });

            return $locked;
        });
    }
}
