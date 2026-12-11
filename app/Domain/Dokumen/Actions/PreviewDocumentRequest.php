<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Services\DocumentPdfRenderer;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PreviewDocumentRequest
{
    public function __construct(
        private readonly DocumentPdfRenderer $pdfRenderer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{pdf: string, filename: string}
     */
    public function handle(User $actor, DocumentRequest $documentRequest): array
    {
        if (! $documentRequest->status->canBePrintedOrPreviewed()) {
            throw new HttpException(403, 'Pratinjau surat hanya tersedia mulai status Disetujui.');
        }

        if (! is_array($documentRequest->applicant_snapshot)) {
            throw new HttpException(422, 'Data snapshot pemohon belum tersedia.');
        }

        $documentRequest->loadMissing(['documentType.currentTemplate', 'template', 'sourceRequest.template', 'approver']);
        $template = $this->resolveTemplate($documentRequest);

        if ($template === null) {
            throw new HttpException(422, 'Templat surat belum tersedia untuk jenis surat ini.');
        }

        $this->auditLogger->log(
            action: 'document_request.previewed',
            subject: $documentRequest,
            after: [
                'public_id' => $documentRequest->public_id,
                'status' => $documentRequest->status->value,
                'template_version' => $template->version,
            ],
            actor: $actor,
        );

        $pdf = $this->pdfRenderer->renderPdf(
            documentRequest: $documentRequest,
            template: $template,
            isPreview: true,
        );

        $safeNumber = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($documentRequest->letter_number ?? $documentRequest->public_id)) ?? $documentRequest->public_id;

        return [
            'pdf' => $pdf,
            'filename' => "pratinjau-{$safeNumber}.pdf",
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
