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

final class RequestDocumentRevision
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, DocumentRequest $documentRequest, string $note): DocumentRequest
    {
        $trimmedNote = trim($note);

        if ($trimmedNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan perbaikan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($actor, $documentRequest, $trimmedNote): DocumentRequest {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== DocumentRequestStatus::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Diajukan yang dapat diminta perbaikan.',
                ]);
            }

            $before = $locked->toAuditArray();
            $now = Date::now();

            $locked->status = DocumentRequestStatus::PerluPerbaikan;
            $locked->status_note = $trimmedNote;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::PerluPerbaikan,
                'from_status' => DocumentRequestStatus::Diajukan->value,
                'to_status' => DocumentRequestStatus::PerluPerbaikan->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.revision_requested',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::PerluPerbaikan,
                    fromStatus: DocumentRequestStatus::Diajukan,
                    toStatus: DocumentRequestStatus::PerluPerbaikan,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
