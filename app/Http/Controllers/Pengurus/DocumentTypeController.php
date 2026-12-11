<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\SaveDocumentTemplate;
use App\Domain\Dokumen\Actions\SyncDocumentTypeFields;
use App\Domain\Dokumen\Actions\ToggleDocumentTypeStatus;
use App\Domain\Dokumen\Actions\UpdateDocumentType;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Dokumen\Services\LetterNumberFormatter;
use App\Domain\Dokumen\Services\TemplatePlaceholderRegistry;
use App\Domain\Dokumen\Services\TemplateRenderer;
use App\Domain\Shared\Settings\AppSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreDocumentTemplateRequest;
use App\Http\Requests\Pengurus\StoreDocumentTypeRequest;
use App\Http\Requests\Pengurus\SyncDocumentTypeFieldsRequest;
use App\Http\Requests\Pengurus\ToggleDocumentTypeStatusRequest;
use App\Http\Requests\Pengurus\UpdateDocumentTypeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    public function index(
        Request $request,
        AppSettings $appSettings,
        LetterNumberFormatter $letterNumberFormatter,
    ): Response {
        Gate::authorize('viewAny', DocumentType::class);

        /** @var User $actor */
        $actor = $request->user();

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = is_string($request->query('status')) ? $request->query('status') : 'semua';

        if (! in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }

        $perPage = is_numeric($request->query('per_page'))
            ? max(1, min(100, (int) $request->query('per_page')))
            : 20;

        $paginator = DocumentType::query()
            ->with('currentTemplate:id,version')
            ->withCount('fields')
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function ($sub) use ($escaped): void {
                    $sub->where('name', 'ILIKE', "%{$escaped}%")
                        ->orWhere('code', 'ILIKE', "%{$escaped}%");
                });
            })
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $data = $paginator->getCollection()
            ->map(static fn (DocumentType $type): array => [
                'public_id' => $type->public_id,
                'code' => $type->code,
                'name' => $type->name,
                'description' => $type->description,
                'attachment_policy' => $type->attachment_policy->value,
                'is_active' => $type->is_active,
                'fields_count' => (int) ($type->fields_count ?? 0),
                'current_template_version' => $type->currentTemplate?->version,
                'updated_at' => $type->updated_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                'can' => [
                    'update' => $actor->can('update', $type),
                    'toggle_status' => $actor->can('update', $type),
                ],
            ])
            ->values()
            ->all();

        $settings = $appSettings->documentSettings();

        return Inertia::render('Pengurus/JenisSurat/Index', [
            'document_types' => [
                'data' => $data,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
                'links' => [
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'settings' => $settings,
            'letter_number_preview' => $letterNumberFormatter->preview($settings[AppSettings::KEY_LETTER_NUMBER_FORMAT]),
            'letter_number_tokens' => $letterNumberFormatter->availableTokens(),
            'attachment_policies' => AttachmentPolicy::values(),
            'can' => [
                'create' => $actor->can('create', DocumentType::class),
                'update_settings' => $actor->can('manage-document-settings'),
            ],
        ]);
    }

    public function store(StoreDocumentTypeRequest $request, CreateDocumentType $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description?: string|null, attachment_policy: string, is_active?: bool} $validated */
        $validated = $request->validated();

        $documentType = $action->execute($validated, $actor);

        return to_route('pengurus.jenis-surat.edit', $documentType)
            ->with('success', "Jenis surat {$documentType->name} berhasil ditambahkan.");
    }

    public function edit(
        Request $request,
        DocumentType $documentType,
        AppSettings $appSettings,
        LetterNumberFormatter $letterNumberFormatter,
        TemplatePlaceholderRegistry $placeholderRegistry,
        TemplateRenderer $templateRenderer,
    ): Response {
        Gate::authorize('view', $documentType);

        /** @var User $actor */
        $actor = $request->user();

        $documentType->load([
            'fields',
            'currentTemplate.creator',
            'templates.creator',
        ]);

        $settings = $appSettings->documentSettings();
        $currentTemplate = $documentType->currentTemplate;

        $previewHtml = $currentTemplate !== null
            ? $templateRenderer->renderSample(
                $currentTemplate->body_html,
                $documentType,
                $documentType->fields,
                $settings,
            )
            : '';

        return Inertia::render('Pengurus/JenisSurat/Edit', [
            'document_type' => [
                'public_id' => $documentType->public_id,
                'code' => $documentType->code,
                'name' => $documentType->name,
                'description' => $documentType->description,
                'attachment_policy' => $documentType->attachment_policy->value,
                'is_active' => $documentType->is_active,
                'current_template_version' => $currentTemplate?->version,
                'updated_at' => $documentType->updated_at?->setTimezone('Asia/Makassar')->toIso8601String(),
            ],
            'fields' => $documentType->fields
                ->map(static fn (DocumentTypeField $field): array => [
                    'id' => $field->id,
                    'key' => $field->key,
                    'label' => $field->label,
                    'input_type' => $field->input_type->value,
                    'options' => $field->options,
                    'is_required' => $field->is_required,
                    'max_length' => $field->max_length,
                    'sort_order' => $field->sort_order,
                ])
                ->values()
                ->all(),
            'current_template' => $currentTemplate !== null ? [
                'id' => $currentTemplate->id,
                'version' => $currentTemplate->version,
                'body_html' => $currentTemplate->body_html,
                'field_snapshot' => $currentTemplate->field_snapshot,
                'created_by_label' => $currentTemplate->creator?->displayName() ?? 'Sistem',
                'created_at' => $currentTemplate->created_at->setTimezone('Asia/Makassar')->toIso8601String(),
            ] : null,
            'template_versions' => $documentType->templates
                ->map(static fn (DocumentTemplate $template): array => [
                    'id' => $template->id,
                    'version' => $template->version,
                    'body_html' => $template->body_html,
                    'created_by_label' => $template->creator?->displayName() ?? 'Sistem',
                    'created_at' => $template->created_at->setTimezone('Asia/Makassar')->toIso8601String(),
                    'is_current' => $template->id === $documentType->current_template_id,
                ])
                ->values()
                ->all(),
            'preview_html' => $previewHtml,
            'preview_letter_number' => $letterNumberFormatter->preview(
                $settings[AppSettings::KEY_LETTER_NUMBER_FORMAT],
                $documentType->code,
            ),
            'letterhead' => $appSettings->letterhead(),
            'placeholders' => $placeholderRegistry->catalogForFields($documentType->fields),
            'input_types' => DocumentFieldInputType::values(),
            'attachment_policies' => AttachmentPolicy::values(),
            'upload_rules' => [
                'max_files' => 3,
                'max_kb' => 2048,
                'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
            ],
            'can' => [
                'update' => $actor->can('update', $documentType),
                'manage_fields' => $actor->can('update', $documentType),
                'save_template' => $actor->can('update', $documentType),
            ],
        ]);
    }

    public function update(
        UpdateDocumentTypeRequest $request,
        DocumentType $documentType,
        UpdateDocumentType $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description?: string|null, attachment_policy: string, is_active: bool} $validated */
        $validated = $request->validated();

        $action->execute($documentType, $validated, $actor);

        return to_route('pengurus.jenis-surat.edit', $documentType)
            ->with('success', 'Informasi jenis surat berhasil diperbarui.');
    }

    public function toggleStatus(
        ToggleDocumentTypeStatusRequest $request,
        DocumentType $documentType,
        ToggleDocumentTypeStatus $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{is_active: bool} $validated */
        $validated = $request->validated();

        $updated = $action->execute($documentType, $validated['is_active'], $actor);

        $statusLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Jenis surat {$updated->name} berhasil {$statusLabel}.");
    }

    public function syncFields(
        SyncDocumentTypeFieldsRequest $request,
        DocumentType $documentType,
        SyncDocumentTypeFields $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{fields: list<array{key: string, label: string, input_type: string, options?: list<string>|null, is_required: bool, max_length?: int|null, sort_order?: int}>} $validated */
        $validated = $request->validated();

        $action->execute($documentType, $validated['fields'], $actor);

        return to_route('pengurus.jenis-surat.edit', $documentType)
            ->with('success', 'Daftar field tambahan berhasil disimpan.');
    }

    public function storeTemplate(
        StoreDocumentTemplateRequest $request,
        DocumentType $documentType,
        SaveDocumentTemplate $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{body_html: string} $validated */
        $validated = $request->validated();

        $template = $action->execute($documentType, $validated['body_html'], $actor);

        return to_route('pengurus.jenis-surat.edit', $documentType)
            ->with('success', "Templat versi {$template->version} berhasil disimpan.");
    }
}
