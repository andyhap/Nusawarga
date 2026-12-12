<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Inventaris\Actions\CreateInventoryItem;
use App\Domain\Inventaris\Actions\UpdateInventoryItem;
use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreInventoryItemRequest;
use App\Http\Requests\Pengurus\UpdateInventoryItemRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage', InventoryItem::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $tab = $request->query('tab') === 'barang' ? 'barang' : 'peminjaman';
        $search = trim((string) $request->query('q', ''));

        $statusFilter = $request->query('status');
        $selectedStatus = is_string($statusFilter) && in_array($statusFilter, InventoryLoanStatus::values(), true)
            ? $statusFilter
            : 'semua';

        $itemsQuery = InventoryItem::query()
            ->withCount([
                'loans as active_loans_count' => static function ($query): void {
                    $query->whereIn('status', InventoryLoanStatus::occupyingValues());
                },
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id');

        if ($search !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $itemsQuery->where(function ($query) use ($pattern): void {
                $query->where('name', 'ilike', $pattern)
                    ->orWhere('description', 'ilike', $pattern);
            });
        }

        $itemsPaginator = $itemsQuery->paginate(20, ['*'], 'items_page')->withQueryString();

        $loansQuery = InventoryLoan::query()
            ->with([
                'item',
                'household.headOfFamily',
                'decider.household.headOfFamily',
            ])
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 0 WHEN 'disetujui' THEN 1 WHEN 'dipinjam' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($selectedStatus !== 'semua') {
            $loansQuery->where('status', $selectedStatus);
        }

        $loansPaginator = $loansQuery->paginate(20, ['*'], 'loans_page')->withQueryString();

        return Inertia::render('Pengurus/Inventaris/Index', [
            'items' => [
                'data' => $itemsPaginator->getCollection()->map(static function (InventoryItem $item) use ($actor, $timezone): array {
                    return [
                        'public_id' => $item->public_id,
                        'name' => $item->name,
                        'description' => $item->description,
                        'total_units' => $item->total_units,
                        'condition' => $item->condition->value,
                        'is_active' => $item->is_active,
                        'active_loans_count' => (int) ($item->active_loans_count ?? 0),
                        'updated_at' => $item->updated_at?->setTimezone($timezone)->toIso8601String(),
                        'can' => [
                            'update' => $actor->can('update', $item),
                        ],
                    ];
                })->values()->all(),
                'meta' => [
                    'current_page' => $itemsPaginator->currentPage(),
                    'last_page' => $itemsPaginator->lastPage(),
                    'per_page' => $itemsPaginator->perPage(),
                    'total' => $itemsPaginator->total(),
                ],
                'links' => [
                    'prev' => $itemsPaginator->previousPageUrl(),
                    'next' => $itemsPaginator->nextPageUrl(),
                ],
            ],
            'loans' => [
                'data' => $loansPaginator->getCollection()->map(static function (InventoryLoan $loan) use ($actor, $timezone): array {
                    $canDecide = $actor->can('decide', $loan);
                    $household = $loan->household;

                    return [
                        'public_id' => $loan->public_id,
                        'item_public_id' => $loan->item->public_id,
                        'item_name' => $loan->item->name,
                        'item_total_units' => $loan->item->total_units,
                        'borrower' => [
                            'household_public_id' => $household->public_id,
                            'head_name' => $household->headOfFamily->full_name ?? '-',
                            'address' => $household->address,
                        ],
                        'quantity' => $loan->quantity,
                        'start_date' => $loan->start_date->toDateString(),
                        'end_date' => $loan->end_date->toDateString(),
                        'purpose' => $loan->purpose,
                        'status' => $loan->status->value,
                        'decided_by_name' => $loan->decider?->displayName(),
                        'decided_at' => $loan->decided_at?->setTimezone($timezone)->toIso8601String(),
                        'decision_note' => $loan->decision_note,
                        'borrowed_at' => $loan->borrowed_at?->setTimezone($timezone)->toIso8601String(),
                        'returned_at' => $loan->returned_at?->setTimezone($timezone)->toIso8601String(),
                        'return_condition' => $loan->return_condition?->value,
                        'return_note' => $loan->return_note,
                        'created_at' => $loan->created_at?->setTimezone($timezone)->toIso8601String(),
                        'can' => [
                            'approve' => $canDecide && $loan->status->canApprove(),
                            'reject' => $canDecide && $loan->status->canReject(),
                            'cancel' => $canDecide && $loan->status->canCancelByPengurus(),
                            'mark_borrowed' => $canDecide && $loan->status->canMarkBorrowed(),
                            'mark_returned' => $canDecide && $loan->status->canMarkReturned(),
                        ],
                    ];
                })->values()->all(),
                'meta' => [
                    'current_page' => $loansPaginator->currentPage(),
                    'last_page' => $loansPaginator->lastPage(),
                    'per_page' => $loansPaginator->perPage(),
                    'total' => $loansPaginator->total(),
                ],
                'links' => [
                    'prev' => $loansPaginator->previousPageUrl(),
                    'next' => $loansPaginator->nextPageUrl(),
                ],
            ],
            'conditions' => InventoryCondition::values(),
            'statuses' => InventoryLoanStatus::values(),
            'filters' => [
                'tab' => $tab,
                'status' => $selectedStatus,
                'q' => $search,
            ],
            'can' => [
                'create_item' => $actor->can('create', InventoryItem::class),
            ],
        ]);
    }

    public function store(StoreInventoryItemRequest $request, CreateInventoryItem $action): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            name: (string) $validated['name'],
            description: isset($validated['description']) ? (string) $validated['description'] : null,
            totalUnits: (int) $validated['total_units'],
            condition: InventoryCondition::from((string) $validated['condition']),
            isActive: array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            actor: $actor,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'barang'])
            ->with('success', 'Barang inventaris berhasil ditambahkan.');
    }

    public function update(
        UpdateInventoryItemRequest $request,
        InventoryItem $inventoryItem,
        UpdateInventoryItem $action,
    ): RedirectResponse {
        Gate::authorize('update', $inventoryItem);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            item: $inventoryItem,
            name: (string) $validated['name'],
            description: isset($validated['description']) ? (string) $validated['description'] : null,
            totalUnits: (int) $validated['total_units'],
            condition: InventoryCondition::from((string) $validated['condition']),
            isActive: (bool) $validated['is_active'],
            actor: $actor,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'barang'])
            ->with('success', 'Data barang inventaris berhasil diperbarui.');
    }
}
