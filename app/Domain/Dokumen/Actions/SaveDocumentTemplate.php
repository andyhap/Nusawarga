<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Dokumen\Services\TemplatePlaceholderRegistry;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveDocumentTemplate
{
    public function __construct(
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly TemplatePlaceholderRegistry $placeholderRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(DocumentType $documentType, string $rawBodyHtml, User $actor): DocumentTemplate
    {
        return DB::transaction(function () use ($documentType, $rawBodyHtml, $actor): DocumentTemplate {
            /** @var DocumentType $lockedType */
            $lockedType = DocumentType::query()
                ->with('fields')
                ->lockForUpdate()
                ->findOrFail($documentType->id);

            $sanitizedHtml = $this->htmlSanitizer->sanitize($rawBodyHtml);

            if ($sanitizedHtml === '') {
                throw ValidationException::withMessages([
                    'body_html' => 'Isi templat surat tidak boleh kosong setelah dibersihkan.',
                ]);
            }

            $fieldKeys = array_values(
                $lockedType->fields
                    ->map(static fn (DocumentTypeField $field): string => $field->key)
                    ->all(),
            );

            $unknownKeys = $this->placeholderRegistry->findUnknownKeys($sanitizedHtml, $fieldKeys);

            if ($unknownKeys !== []) {
                throw ValidationException::withMessages([
                    'body_html' => 'Templat mengandung placeholder yang tidak dikenal: '
                        .implode(', ', array_map(static fn (string $key): string => '{{'.$key.'}}', $unknownKeys))
                        .'.',
                ]);
            }

            $latestVersion = (int) DocumentTemplate::query()
                ->where('document_type_id', $lockedType->id)
                ->max('version');

            $nextVersion = $latestVersion + 1;

            $fieldSnapshot = $lockedType->fields
                ->map(static fn (DocumentTypeField $field): array => $field->toSnapshotArray())
                ->values()
                ->all();

            $previousTemplateId = $lockedType->current_template_id;

            $template = DocumentTemplate::query()->create([
                'document_type_id' => $lockedType->id,
                'version' => $nextVersion,
                'body_html' => $sanitizedHtml,
                'field_snapshot' => $fieldSnapshot,
                'created_by' => $actor->getKey(),
                'created_at' => Date::now(),
            ]);

            $lockedType->update([
                'current_template_id' => $template->id,
            ]);

            $this->auditLogger->log(
                action: 'document_template.created',
                subject: $lockedType,
                before: [
                    'current_template_id' => $previousTemplateId,
                ],
                after: [
                    'current_template_id' => $template->id,
                    'version' => $template->version,
                    'field_count' => count($fieldSnapshot),
                ],
                actor: $actor,
            );

            return $template;
        });
    }
}
