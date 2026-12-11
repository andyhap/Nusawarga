<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Services\DocumentPdfRenderer;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PrintDocumentRequest
{
    public function __construct(
        private readonly DocumentPdfRenderer $pdfRenderer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{pdf: string, filename: string, request: DocumentRequest}
     */
    public function handle(User $actor, DocumentRequest $documentRequest): array
    {
        /** @var array{request: DocumentRequest, template: DocumentTemplate} $result */
        $result = DB::transaction(function () use ($actor, $documentRequest): array {
            /** @var DocumentRequest $locked */
            $locked = DocumentRequest::query()
                ->with(['documentType.currentTemplate', 'template', 'sourceRequest.template', 'approver'])
                ->whereKey($documentRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canBePrintedOrPreviewed()) {
                throw ValidationException::withMessages([
                    'status' => 'PDF resmi hanya dapat dicetak setelah pengajuan disetujui Ketua RT.',
                ]);
            }

            if (! is_array($locked->applicant_snapshot)) {
                throw ValidationException::withMessages([
                    'status' => 'Data snapshot pemohon belum tersedia.',
                ]);
            }

            $template = $this->resolveTemplate($locked);

            if ($template === null) {
                throw ValidationException::withMessages([
                    'template' => 'Templat surat belum tersedia untuk jenis surat ini.',
                ]);
            }

            $before = $locked->toAuditArray();
            $fromStatus = $locked->status;
            $isFirstPrint = $fromStatus === DocumentRequestStatus::Disetujui;
            $now = Date::now();

            if ($locked->template_id === null) {
                $locked->template_id = $template->getKey();
            }

            if ($isFirstPrint) {
                $locked->status = DocumentRequestStatus::Dicetak;
            }

            $locked->printed_count++;
            $locked->save();

            $logAction = $isFirstPrint
                ? DocumentRequestLogAction::Cetak
                : DocumentRequestLogAction::CetakUlang;

            DocumentRequestLog::query()->create([
                'request_id' => $locked->getKey(),
                'action' => $logAction,
                'from_status' => $fromStatus->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'note' => $isFirstPrint
                    ? "Cetak pertama (templat v{$template->version})"
                    : "Cetak ulang ke-{$locked->printed_count} (templat v{$template->version})",
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: $isFirstPrint ? 'document_request.printed' : 'document_request.reprinted',
                subject: $locked,
                before: $before,
                after: [
                    ...$locked->toAuditArray(),
                    'template_version' => $template->version,
                ],
                actor: $actor,
            );

            if ($isFirstPrint) {
                DB::afterCommit(static function () use ($locked, $actor): void {
                    event(new DocumentRequestStatusChanged(
                        documentRequestId: $locked->getKey(),
                        documentRequestPublicId: $locked->public_id,
                        action: DocumentRequestLogAction::Cetak,
                        fromStatus: DocumentRequestStatus::Disetujui,
                        toStatus: DocumentRequestStatus::Dicetak,
                        actorUserId: $actor->getKey(),
                    ));
                });
            }

            return [
                'request' => $locked,
                'template' => $template,
            ];
        });

        $pdf = $this->pdfRenderer->renderPdf(
            documentRequest: $result['request'],
            template: $result['template'],
            isPreview: false,
        );

        $safeNumber = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($result['request']->letter_number ?? $result['request']->public_id)) ?? $result['request']->public_id;

        return [
            'pdf' => $pdf,
            'filename' => "surat-{$safeNumber}.pdf",
            'request' => $result['request'],
        ];
    }

    private function resolveTemplate(DocumentRequest $request): ?DocumentTemplate
    {
        if ($request->template !== null) {
            return $request->template;
        }

        if ($request->kind === DocumentRequestKind::Salinan && $request->sourceRequest?->template !== null) {
            return $request->sourceRequest->template;
        }

        return $request->documentType->currentTemplate;
    }
}
