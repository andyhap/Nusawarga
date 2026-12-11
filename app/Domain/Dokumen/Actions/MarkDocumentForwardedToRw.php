<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarkDocumentForwardedToRw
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

            if (! $locked->status->canBeForwardedToRw()) {
                throw ValidationException::withMessages([
                    'status' => 'Penanda Diteruskan ke RW/Desa hanya tersedia untuk surat berstatus Dicetak, Siap Diambil, atau Diambil.',
                ]);
            }

            $before = $locked->toAuditArray();
            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;
            $now = Date::now();

            $locked->forwarded_to_rw_at = $now->toImmutable();
            $locked->forwarded_note = $trimmedNote;
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::DiteruskanRw,
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.forwarded_to_rw',
                subject: $locked,
                before: $before,
                after: $locked->toAuditArray(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
