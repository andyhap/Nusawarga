<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RejectDocumentRequest
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, DocumentRequest $documentRequest, string $note): DocumentRequest
    {
        $trimmedNote = trim($note);

        if ($trimmedNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($actor, $documentRequest, $trimmedNote): DocumentRequest {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [
                DocumentRequestStatus::Diajukan,
                DocumentRequestStatus::Diverifikasi,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan hanya dapat ditolak pada status Diajukan atau Diverifikasi.',
                ]);
            }

            if ($locked->status === DocumentRequestStatus::Diajukan && ! $actor->isSekretaris()) {
                throw new AuthorizationException('Hanya Sekretaris yang dapat menolak pengajuan pada tahap verifikasi.');
            }

            if ($locked->status === DocumentRequestStatus::Diverifikasi && ! $actor->isKetua()) {
                throw new AuthorizationException('Hanya Ketua RT yang dapat menolak pengajuan pada tahap persetujuan.');
            }

            $fromStatus = $locked->status;
            $before = $locked->toAuditArray();
            $now = Date::now();

            $locked->status = DocumentRequestStatus::Ditolak;
            $locked->status_note = $trimmedNote;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::Ditolak,
                'from_status' => $fromStatus->value,
                'to_status' => DocumentRequestStatus::Ditolak->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.rejected',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $fromStatus, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::Ditolak,
                    fromStatus: $fromStatus,
                    toStatus: DocumentRequestStatus::Ditolak,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
