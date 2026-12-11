<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\MarkDocumentForwardedToRw;
use App\Domain\Dokumen\Actions\MarkDocumentPickedUp;
use App\Domain\Dokumen\Actions\MarkDocumentReadyForPickup;
use App\Domain\Dokumen\Actions\PrintDocumentRequest;
use App\Domain\Dokumen\Actions\RejectDocumentRequest;
use App\Domain\Dokumen\Actions\RequestDocumentRevision;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\DocumentRequestNoteRequest;
use App\Http\Requests\Pengurus\DocumentRequestOptionalNoteRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentRequestController extends Controller
{
    public function index(Request $request, DocumentRequestPresenter $presenter): Response
    {
        Gate::authorize('viewAnyPengurus', DocumentRequest::class);

        /** @var User $actor */
        $actor = $request->user();

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = is_string($request->query('status')) ? $request->query('status') : 'perlu_tindakan';
        $validStatuses = array_merge(['perlu_tindakan', 'semua'], DocumentRequestStatus::values());

        if (! in_array($status, $validStatuses, true)) {
            $status = 'perlu_tindakan';
        }

        $actionableStatuses = self::actionableStatusesFor($actor);

        $perPage = is_numeric($request->query('per_page'))
            ? max(1, min(100, (int) $request->query('per_page')))
            : 20;

        $paginator = DocumentRequest::query()
            ->with([
                'documentType:id,public_id,code,name',
                'applicant:id,full_name',
                'household:id,public_id,address',
            ])
            ->when($status === 'perlu_tindakan', fn ($query) => $query->whereIn('status', $actionableStatuses))
            ->when($status !== 'perlu_tindakan' && $status !== 'semua', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function ($sub) use ($escaped): void {
                    $sub->where('letter_number', 'ILIKE', "%{$escaped}%")
                        ->orWhere('purpose', 'ILIKE', "%{$escaped}%")
                        ->orWhereHas('applicant', fn ($applicantQuery) => $applicantQuery->where('full_name', 'ILIKE', "%{$escaped}%"))
                        ->orWhereHas('documentType', fn ($typeQuery) => $typeQuery->where('name', 'ILIKE', "%{$escaped}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginator->getCollection()
            ->map(static fn (DocumentRequest $item): array => $presenter->toPengurusListItem($item))
            ->values()
            ->all();

        $rawCounts = DocumentRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();

        $statusCounts = [
            'perlu_tindakan' => 0,
            'semua' => array_sum($rawCounts),
        ];

        foreach (DocumentRequestStatus::values() as $statusValue) {
            $count = $rawCounts[$statusValue] ?? 0;
            $statusCounts[$statusValue] = $count;

            if (in_array($statusValue, $actionableStatuses, true)) {
                $statusCounts['perlu_tindakan'] += $count;
            }
        }

        return Inertia::render('Pengurus/Dokumen/Index', [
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
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'status_counts' => $statusCounts,
        ]);
    }

    public function show(
        Request $request,
        DocumentRequest $documentRequest,
        DocumentRequestPresenter $presenter,
    ): Response {
        Gate::authorize('viewAsPengurus', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        return Inertia::render('Pengurus/Dokumen/Show', $presenter->toPengurusShowProps($documentRequest, $actor));
    }

    public function verify(
        DocumentRequestOptionalNoteRequest $request,
        DocumentRequest $documentRequest,
        VerifyDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('verify', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $note = $request->validated('note');
        $action->handle($actor, $documentRequest, is_string($note) ? $note : null);

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Pengajuan surat berhasil diverifikasi dan diteruskan ke Ketua RT.');
    }

    public function requestRevision(
        DocumentRequestNoteRequest $request,
        DocumentRequest $documentRequest,
        RequestDocumentRevision $action,
    ): RedirectResponse {
        Gate::authorize('requestRevision', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $action->handle($actor, $documentRequest, (string) $request->validated('note'));

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Pengajuan dikembalikan kepada warga untuk perbaikan.');
    }

    public function reject(
        DocumentRequestNoteRequest $request,
        DocumentRequest $documentRequest,
        RejectDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('reject', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $action->handle($actor, $documentRequest, (string) $request->validated('note'));

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Pengajuan surat telah ditolak.');
    }

    public function approve(
        DocumentRequestOptionalNoteRequest $request,
        DocumentRequest $documentRequest,
        ApproveDocumentRequest $action,
    ): RedirectResponse {
        Gate::authorize('approve', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $note = $request->validated('note');
        $approved = $action->handle($actor, $documentRequest, is_string($note) ? $note : null);

        return redirect()
            ->route('pengurus.dokumen.show', $approved)
            ->with('success', "Pengajuan disetujui dengan nomor surat {$approved->letter_number}.");
    }

    public function print(
        Request $request,
        DocumentRequest $documentRequest,
        PrintDocumentRequest $action,
    ): HttpResponse {
        Gate::authorize('print', $documentRequest);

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

    public function markReady(
        DocumentRequestOptionalNoteRequest $request,
        DocumentRequest $documentRequest,
        MarkDocumentReadyForPickup $action,
    ): RedirectResponse {
        Gate::authorize('markReady', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $note = $request->validated('note');
        $action->handle($actor, $documentRequest, is_string($note) ? $note : null);

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Surat ditandai Siap Diambil.');
    }

    public function markPickedUp(
        DocumentRequestOptionalNoteRequest $request,
        DocumentRequest $documentRequest,
        MarkDocumentPickedUp $action,
    ): RedirectResponse {
        Gate::authorize('markPickedUp', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $note = $request->validated('note');
        $action->handle($actor, $documentRequest, is_string($note) ? $note : null);

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Surat ditandai sudah Diambil.');
    }

    public function markForwardedToRw(
        DocumentRequestOptionalNoteRequest $request,
        DocumentRequest $documentRequest,
        MarkDocumentForwardedToRw $action,
    ): RedirectResponse {
        Gate::authorize('markForwardedToRw', $documentRequest);

        /** @var User $actor */
        $actor = $request->user();

        $note = $request->validated('note');
        $action->handle($actor, $documentRequest, is_string($note) ? $note : null);

        return redirect()
            ->route('pengurus.dokumen.show', $documentRequest)
            ->with('success', 'Penanda diteruskan ke RW/Desa berhasil disimpan.');
    }

    /**
     * @return list<string>
     */
    public static function actionableStatusesFor(User $user): array
    {
        $statuses = [];

        if ($user->isSekretaris()) {
            $statuses[] = DocumentRequestStatus::Diajukan->value;
            $statuses[] = DocumentRequestStatus::Disetujui->value;
            $statuses[] = DocumentRequestStatus::Dicetak->value;
        }

        if ($user->isKetua()) {
            $statuses[] = DocumentRequestStatus::Diverifikasi->value;
        }

        return array_values(array_unique($statuses));
    }
}
