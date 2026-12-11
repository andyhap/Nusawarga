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

final class MarkDocumentPickedUp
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

            if ($locked->status !== DocumentRequestStatus::SiapDiambil) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya surat berstatus Siap Diambil yang dapat ditandai Diambil.',
                ]);
            }

            $before = $locked->toAuditArray();
            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;
            $now = Date::now();

            $locked->status = DocumentRequestStatus::Diambil;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::Diambil,
                'from_status' => DocumentRequestStatus::SiapDiambil->value,
                'to_status' => DocumentRequestStatus::Diambil->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.picked_up',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::Diambil,
                    fromStatus: DocumentRequestStatus::SiapDiambil,
                    toStatus: DocumentRequestStatus::Diambil,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
