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

final class VerifyDocumentRequest
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, DocumentRequest $documentRequest, ?string $note = null): DocumentRequest
    {
        return DB::transaction(function () use ($actor, $documentRequest, $note): DocumentRequest {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== DocumentRequestStatus::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Diajukan yang dapat diverifikasi.',
                ]);
            }

            $before = $locked->toAuditArray();
            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;
            $now = Date::now();

            $locked->status = DocumentRequestStatus::Diverifikasi;
            $locked->status_note = null;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::Diverifikasi,
                'from_status' => DocumentRequestStatus::Diajukan->value,
                'to_status' => DocumentRequestStatus::Diverifikasi->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.verified',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::Diverifikasi,
                    fromStatus: DocumentRequestStatus::Diajukan,
                    toStatus: DocumentRequestStatus::Diverifikasi,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
