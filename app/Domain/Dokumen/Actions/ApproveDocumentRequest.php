<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Dokumen\Services\ApplicantSnapshotBuilder;
use App\Domain\Dokumen\Services\LetterNumberGenerator;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApproveDocumentRequest
{
    public function __construct(
        private readonly LetterNumberGenerator $letterNumberGenerator,
        private readonly ApplicantSnapshotBuilder $snapshotBuilder,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        User $actor,
        DocumentRequest $documentRequest,
        ?string $note = null,
        ?CarbonInterface $approvedAt = null,
    ): DocumentRequest {
        return DB::transaction(function () use ($actor, $documentRequest, $note, $approvedAt): DocumentRequest {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->with(['documentType', 'applicant', 'household', 'sourceRequest'])
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== DocumentRequestStatus::Diverifikasi) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Diverifikasi yang dapat disetujui.',
                ]);
            }

            $before = $locked->toAuditArray();
            $now = ($approvedAt ?? Date::now('Asia/Makassar'))->setTimezone('Asia/Makassar');
            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            if ($locked->kind === DocumentRequestKind::Salinan) {
                $source = $locked->sourceRequest;

                if ($source === null || $source->letter_number === null) {
                    throw ValidationException::withMessages([
                        'status' => 'Surat asal untuk pengajuan salinan belum memiliki nomor surat.',
                    ]);
                }

                $locked->letter_year = $source->letter_year;
                $locked->letter_sequence = $source->letter_sequence;
                $locked->letter_number = $source->letter_number;
                $locked->applicant_snapshot = $source->applicant_snapshot
                    ?? $this->snapshotBuilder->build($locked->applicant, $locked->household);
            } else {
                $generated = $this->letterNumberGenerator->generate($locked->documentType, $now);

                $locked->letter_year = $generated->year;
                $locked->letter_sequence = $generated->sequence;
                $locked->letter_number = $generated->formatted;
                $locked->applicant_snapshot = $this->snapshotBuilder->build($locked->applicant, $locked->household);
            }

            $locked->status = DocumentRequestStatus::Disetujui;
            $locked->status_note = null;
            $locked->approved_by = $actor->getKey();
            $locked->approved_at = $now->toImmutable();
            $locked->save();

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => DocumentRequestLogAction::Disetujui,
                'from_status' => DocumentRequestStatus::Diverifikasi->value,
                'to_status' => DocumentRequestStatus::Disetujui->value,
                'actor_id' => $actor->getKey(),
                'note' => $trimmedNote,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'document_request.approved',
                subject: $locked,
                before: $before,
                after: [
                    ...$locked->toAuditArray(),
                    'own_household_approval' => $actor->belongsToHousehold($locked->household_id),
                ],
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked, $actor, $trimmedNote): void {
                event(new DocumentRequestStatusChanged(
                    documentRequestId: $locked->getKey(),
                    documentRequestPublicId: $locked->public_id,
                    action: DocumentRequestLogAction::Disetujui,
                    fromStatus: DocumentRequestStatus::Diverifikasi,
                    toStatus: DocumentRequestStatus::Disetujui,
                    actorUserId: $actor->getKey(),
                    note: $trimmedNote,
                ));
            });

            return $locked;
        });
    }
}
