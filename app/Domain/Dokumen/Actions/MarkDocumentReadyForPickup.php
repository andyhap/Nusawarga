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

final class MarkDocumentReadyForPickup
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

            if ($locked->status !== DocumentRequestStatus::Dicetak) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya surat berstatus Dicetak yang dapat ditandai Siap Diambil.',
                ]);
            }

            $before = $locked->toAuditArray();
            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;
            $now = Date::now();

            $locked->status = DocumentRequestStatus::SiapDiambil;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::SiapDiambil,
                'from_status' => DocumentRequestStatus::Dicetak->value,
                'to_status' => DocumentRequestStatus::SiapDiambil->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.marked_ready',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::SiapDiambil,
                    fromStatus: DocumentRequestStatus::Dicetak,
                    toStatus: DocumentRequestStatus::SiapDiambil,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
