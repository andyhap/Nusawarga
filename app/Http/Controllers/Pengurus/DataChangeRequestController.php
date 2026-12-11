<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Warga\Actions\DecideDataChangeRequest;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Services\DataChangeRequestPresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\DecideDataChangeRequestRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DataChangeRequestController extends Controller
{
    public function __construct(
        private readonly DataChangeRequestPresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('viewAny', DataChangeRequest::class);

        $statusFilter = $this->parseStatusFilter($request->query('status'));

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $paginator = DataChangeRequest::query()
            ->with([
                'household:id,public_id,address,whatsapp_number',
                'household.headOfFamily:id,household_id,full_name',
                'resident:id,public_id,household_id,full_name,education,occupation,marital_status,blood_type',
                'requestedBy:id,username',
                'reviewedBy:id,username',
            ])
            ->when(
                $statusFilter !== 'semua',
                static fn ($query) => $query->where('status', $statusFilter),
            )
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $data = $paginator->getCollection()
            ->map(fn (DataChangeRequest $item): array => $this->presenter->presentForPengurus($item, $actor))
            ->values()
            ->all();

        return Inertia::render('Pengurus/Perubahan/Index', [
            'requests' => [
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
                'status' => $statusFilter,
            ],
        ]);
    }

    public function decide(
        DecideDataChangeRequestRequest $request,
        DataChangeRequest $changeRequest,
        DecideDataChangeRequest $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('decide', $changeRequest);

        /** @var array{decision: string, review_note?: string|null} $validated */
        $validated = $request->validated();

        $decided = $action->handle(
            changeRequest: $changeRequest,
            decision: $validated['decision'],
            reviewNote: isset($validated['review_note']) ? (string) $validated['review_note'] : null,
            actor: $actor,
        );

        $message = $decided->status === DataChangeRequestStatus::Disetujui
            ? 'Pengajuan perubahan data disetujui dan data resmi telah diperbarui.'
            : 'Pengajuan perubahan data ditolak.';

        return redirect()
            ->route('pengurus.perubahan.index')
            ->with('success', $message);
    }

    private function parseStatusFilter(mixed $value): string
    {
        if (! is_string($value)) {
            return DataChangeRequestStatus::Menunggu->value;
        }

        $trimmed = trim($value);

        if ($trimmed === 'semua' || in_array($trimmed, DataChangeRequestStatus::values(), true)) {
            return $trimmed;
        }

        return DataChangeRequestStatus::Menunggu->value;
    }
}
