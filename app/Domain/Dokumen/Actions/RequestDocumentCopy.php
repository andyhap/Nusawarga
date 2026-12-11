<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RequestDocumentCopy
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, DocumentRequest $sourceRequest, string $purpose): DocumentRequest
    {
        $trimmedPurpose = trim($purpose);

        if ($trimmedPurpose === '') {
            throw ValidationException::withMessages([
                'purpose' => 'Keperluan permintaan salinan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($actor, $sourceRequest, $trimmedPurpose): DocumentRequest {
            /** @var DocumentRequest $lockedSource */
            $lockedSource = DocumentRequest::query()
                ->whereKey($sourceRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedSource->status->canRequestCopy()) {
                throw ValidationException::withMessages([
                    'status' => 'Salinan hanya dapat diajukan dari surat berstatus Dicetak, Siap Diambil, atau Diambil.',
                ]);
            }

            if ($lockedSource->letter_number === null) {
                throw ValidationException::withMessages([
                    'status' => 'Surat asal belum memiliki nomor surat.',
                ]);
            }

            $household = Household::query()->find($lockedSource->household_id);

            if ($household === null || $household->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan salinan hanya dapat diajukan oleh KK berstatus aktif.',
                ]);
            }

            // Jika surat asal sendiri adalah salinan, tautkan ke surat asal utamanya agar nomor & templat konsisten.
            $canonicalSourceId = $lockedSource->kind === DocumentRequestKind::Salinan && $lockedSource->source_request_id !== null
                ? $lockedSource->source_request_id
                : $lockedSource->getKey();

            $now = Date::now();

            $copy = DocumentRequest::query()->create([
                'household_id' => $lockedSource->household_id,
                'applicant_resident_id' => $lockedSource->applicant_resident_id,
                'document_type_id' => $lockedSource->document_type_id,
                'kind' => DocumentRequestKind::Salinan,
                'source_request_id' => $canonicalSourceId,
                'purpose' => $trimmedPurpose,
                'field_values' => $lockedSource->field_values,
                'status' => DocumentRequestStatus::Diajukan,
            ]);

            DocumentRequestLog::query()->create([
                'request_id' => $copy->getKey(),
                'action' => DocumentRequestLogAction::Diajukan,
                'from_status' => null,
                'to_status' => DocumentRequestStatus::Diajukan->value,
                'actor_id' => $actor->getKey(),
                'note' => "Permintaan salinan dari surat {$lockedSource->letter_number}",
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.copy_requested',
                subject: $copy,
                after: [
                    ...$copy->toAuditArray(),
                    'source_public_id' => $lockedSource->public_id,
                ],
                actor: $actor,
            );

            DB::afterCommit(static function () use ($copy, $actor): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $copy->getKey(),
                    documentRequestPublicId: $copy->public_id,
                    action: DocumentRequestLogAction::Diajukan,
                    fromStatus: null,
                    toStatus: DocumentRequestStatus::Diajukan,
                    actorUserId: $actor->getKey(),
                ));
            });

            return $copy;
        });
    }
}
