<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Dokumen\Services\TemplatePlaceholderRegistry;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SyncDocumentTypeFields
{
    public function __construct(
        private readonly TemplatePlaceholderRegistry $placeholderRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<array{
     *   key: string,
     *   label: string,
     *   input_type: string,
     *   options?: list<string>|null,
     *   is_required: bool,
     *   max_length?: int|null,
     *   sort_order?: int
     * }>  $fields
     * @return Collection<int, DocumentTypeField>
     */
    public function execute(DocumentType $documentType, array $fields, User $actor): Collection
    {
        return DB::transaction(function () use ($documentType, $fields, $actor): Collection {
            /** @var DocumentType $lockedType */
            $lockedType = DocumentType::query()
                ->with(['fields', 'currentTemplate'])
                ->lockForUpdate()
                ->findOrFail($documentType->id);

            $normalized = [];
            $newKeys = [];

            foreach ($fields as $index => $item) {
                $key = strtolower(trim($item['key']));
                $inputType = DocumentFieldInputType::from($item['input_type']);
                $options = null;

                if ($inputType === DocumentFieldInputType::Select) {
                    $rawOptions = $item['options'] ?? [];
                    $options = array_values(array_filter(
                        array_map(static fn (string $option): string => trim($option), $rawOptions),
                        static fn (string $option): bool => $option !== '',
                    ));
                }

                $maxLength = in_array($inputType, [DocumentFieldInputType::Text, DocumentFieldInputType::Textarea], true)
                    && isset($item['max_length'])
                    ? (int) $item['max_length']
                    : null;

                $normalized[] = [
                    'key' => $key,
                    'label' => trim($item['label']),
                    'input_type' => $inputType->value,
                    'options' => $options,
                    'is_required' => (bool) $item['is_required'],
                    'max_length' => $maxLength,
                    'sort_order' => $item['sort_order'] ?? ($index + 1),
                ];
                $newKeys[] = $key;
            }

            if ($lockedType->currentTemplate !== null) {
                $unknownInCurrentTemplate = $this->placeholderRegistry->findUnknownKeys(
                    $lockedType->currentTemplate->body_html,
                    $newKeys,
                );

                if ($unknownInCurrentTemplate !== []) {
                    throw ValidationException::withMessages([
                        'fields' => 'Field yang masih dipakai di templat aktif tidak dapat dihapus sebelum placeholder-nya dihapus dari templat: '
                            .implode(', ', array_map(static fn (string $key): string => '{{'.$key.'}}', $unknownInCurrentTemplate))
                            .'.',
                    ]);
                }
            }

            $before = [
                'fields' => $lockedType->fields
                    ->map(static fn (DocumentTypeField $field): array => $field->toSnapshotArray())
                    ->values()
                    ->all(),
            ];

            DocumentTypeField::query()
                ->where('document_type_id', $lockedType->id)
                ->delete();

            foreach ($normalized as $fieldData) {
                DocumentTypeField::query()->create([
                    'document_type_id' => $lockedType->id,
                    ...$fieldData,
                ]);
            }

            $updatedFields = $lockedType->fields()->get();

            $this->auditLogger->log(
                action: 'document_type.fields_updated',
                subject: $lockedType,
                before: $before,
                after: [
                    'fields' => $updatedFields
                        ->map(static fn (DocumentTypeField $field): array => $field->toSnapshotArray())
                        ->values()
                        ->all(),
                ],
                actor: $actor,
            );

            return $updatedFields;
        });
    }
}
