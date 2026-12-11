<?php

namespace App\Http\Controllers\Dokumen;

use App\Domain\Dokumen\Actions\CancelDocumentRequest;
use App\Domain\Dokumen\Actions\PreviewDocumentRequest;
use App\Domain\Dokumen\Actions\RequestDocumentCopy;
use App\Domain\Dokumen\Actions\ResubmitDocumentRequest;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dokumen\CancelDocumentRequestRequest;
use App\Http\Requests\Dokumen\RequestDocumentCopyRequest;
use App\Http\Requests\Dokumen\ResubmitDocumentRequestRequest;
use App\Http\Requests\Dokumen\StoreDocumentRequestRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentRequestController extends Controller
{
    public function index(Request $request, DocumentRequestPresenter $presenter): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $status = is_string($request->query('status')) ? $request->query('status') : 'semua';
        $validStatuses = array_merge(['semua'], DocumentRequestStatus::values());

        if (! in_array($status, $validStatuses, true)) {
            $status = 'semua';
        }

        $perPage = is_numeric($request->query('per_page'))
            ? max(1, min(100, (int) $request->query('per_page')))
            : 20;

        $household = $actor->household_id !== null
            ? Household::query()->find($actor->household_id)
            : null;

        $paginator = DocumentRequest::query()
            ->ownedBy($actor)
            ->with(['documentType:id,public_id,code,name', 'applicant:id,full_name'])
            ->when($status !== 'semua', fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginator->getCollection()
            ->map(static fn (DocumentRequest $item): array => $presenter->toResidentListItem($item))
            ->values()
            ->all();

        $documentTypes = DocumentType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(static fn (DocumentType $type): array => [
                'public_id' => $type->public_id,
                'code' => $type->code,
                'name' => $type->name,
                'description' => $type->description,
                'attachment_policy' => $type->attachment_policy->value,
            ])
            ->values()
            ->all();

        return Inertia::render('Dokumen/Index', [
            'requests' => [
                'data' => $items,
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
            'document_types' => $documentTypes,
            'filters' => [
                'status' => $status,
            ],
            'can' => [
                'create' => $household !== null && $household->status === HouseholdStatus::Aktif,
            ],
        ]);
    }

    public function create(
        Request $request,
        DocumentType $documentType,
        DocumentRequestPresenter $presenter,
    ): Response {
        Gate::authorize('create', DocumentRequest::class);

        if (! $documentType->is_active) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        $household = Household::query()->find($actor->household_id);

        if ($household === null || $household->status !== HouseholdStatus::Aktif) {
            abort(403, 'Pengajuan surat hanya tersedia untuk KK berstatus aktif.');
        }

        $documentType->load('fields');

        $applicants = Resident::query()
            ->where('household_id', $household->getKey())
            ->where('status', ResidentStatus::Aktif->value)
            ->orderBy('id')
            ->get()
            ->map(static fn (Resident $resident): array => [
                'public_id' => $resident->public_id,
                'full_name' => $resident->full_name,
                'family_relationship' => $resident->family_relationship->value,
                'nik' => $resident->maskedNik(),
            ])
            ->values()
            ->all();

        return Inertia::render('Dokumen/Create', [
            'document_type' => [
                'public_id' => $documentType->public_id,
                'code' => $documentType->code,
                'name' => $documentType->name,
                'description' => $documentType->description,
                'attachment_policy' => $documentType->attachment_policy->value,
            ],
            'fields' => $documentType->fields->map(static fn (DocumentTypeField $field): array => [
                'key' => $field->key,
                'label' => $field->label,
                'input_type' => $field->input_type->value,
                'options' => $field->options,
                'is_required' => $field->is_required,
                'max_length' => $field->max_length,
            ])->values()->all(),
            'applicants' => $applicants,
            'upload_rules' => $presenter->uploadRules(),
            'can' => [
                'submit' => $applicants !== [],
            ],
        ]);
    }

    public function store(
        StoreDocumentRequestRequest $request,
        SubmitDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('create', DocumentRequest::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validated();

        $documentType = DocumentType::query()
            ->where('public_id', (string) $validated['document_type_public_id'])
            ->first();

        if ($documentType === null) {
            return back()->withErrors([
                'document_type_public_id' => 'Jenis surat tidak ditemukan.',
            ]);
        }

        /** @var array<string, mixed> $fieldValues */
        $fieldValues = is_array($validated['field_values'] ?? null) ? $validated['field_values'] : [];

        $attachments = $this->extractUploadedAttachments($request);

        $documentRequest = $action->handle(
            actor: $actor,
            documentType: $documentType,
            applicantResidentPublicId: (string) $validated['applicant_resident_public_id'],
            purpose: (string) $validated['purpose'],
            fieldValues: $fieldValues,
            attachments: $attachments,
        );

        return redirect()
            ->route('dokumen.show', $documentRequest)
            ->with('success', 'Pengajuan surat berhasil dikirim.');
    }

    public function show(
        Request $request,
        DocumentRequest $documentRequest,
        DocumentRequestPresenter $presenter,
    ): Response {
        Gate::authorize('viewAsResident', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        return Inertia::render('Dokumen/Show', $presenter->toResidentShowProps($documentRequest, $actor));
    }

    public function update(
        ResubmitDocumentRequestRequest $request,
        DocumentRequest $documentRequest,
        ResubmitDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('resubmit', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validated();

        /** @var array<string, mixed> $fieldValues */
        $fieldValues = is_array($validated['field_values'] ?? null) ? $validated['field_values'] : [];

        $attachments = $this->extractUploadedAttachments($request);

        /** @var list<string> $removeAttachmentIds */
        $removeAttachmentIds = is_array($validated['remove_attachment_ids'] ?? null)
            ? array_values(array_map('strval', $validated['remove_attachment_ids']))
            : [];

        $action->handle(
            actor: $actor,
            documentRequest: $documentRequest,
            purpose: (string) $validated['purpose'],
            fieldValues: $fieldValues,
            attachments: $attachments,
            removeAttachmentIds: $removeAttachmentIds,
        );

        return redirect()
            ->route('dokumen.show', $documentRequest)
            ->with('success', 'Perbaikan pengajuan surat berhasil dikirim ulang.');
    }

    public function cancel(
        CancelDocumentRequestRequest $request,
        DocumentRequest $documentRequest,
        CancelDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('cancel', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $action->handle($actor, $documentRequest);

        return redirect()
            ->route('dokumen.show', $documentRequest)
            ->with('success', 'Pengajuan surat telah dibatalkan.');
    }

    public function preview(
        Request $request,
        DocumentRequest $documentRequest,
        PreviewDocumentRequest $action,
    ): HttpResponse {
        Gate::authorize('preview', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $result = $action->handle($actor, $documentRequest);

        return response($result['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$result['filename'].'"',
            'Content-Length' => (string) strlen($result['pdf']),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function requestCopy(
        RequestDocumentCopyRequest $request,
        DocumentRequest $documentRequest,
        RequestDocumentCopy $action,
    ): RedirectResponse {
        Gate::authorize('requestCopy', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $copy = $action->handle($actor, $documentRequest, (string) $request->validated('purpose'));

        return redirect()
            ->route('dokumen.show', $copy)
            ->with('success', 'Permintaan salinan surat berhasil dikirim.');
    }

    /**
     * @return list<UploadedFile>
     */
    private function extractUploadedAttachments(Request $request): array
    {
        $raw = $request->file('attachments');

        if ($raw instanceof UploadedFile) {
            return [$raw];
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values($raw);
    }
}
