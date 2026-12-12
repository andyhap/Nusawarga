<?php

namespace App\Http\Controllers\Inventaris;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Inventaris\Services\InventoryAvailabilityService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryAvailabilityService $availabilityService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', InventoryItem::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $tab = $request->query('tab') === 'peminjaman' ? 'peminjaman' : 'katalog';
        $search = trim((string) $request->query('q', ''));
        [$startDate, $endDate] = $this->resolveDateRange($request, $today);

        $itemQuery = InventoryItem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id');

        if ($search !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $itemQuery->where(function ($query) use ($pattern): void {
                $query->where('name', 'ilike', $pattern)
                    ->orWhere('description', 'ilike', $pattern);
            });
        }

        $itemsPaginator = $itemQuery->paginate(20, ['*'], 'items_page')->withQueryString();
        /** @var list<int> $itemIds */
        $itemIds = $itemsPaginator->getCollection()->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $bookedMap = $this->availabilityService->bookedUnitsForItems($itemIds, $startDate, $endDate);

        $loansQuery = InventoryLoan::query()
            ->with('item')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($actor->household_id !== null) {
            $loansQuery->where('household_id', $actor->household_id);
        } else {
            $loansQuery->whereRaw('1 = 0');
        }

        $loansPaginator = $loansQuery->paginate(20, ['*'], 'loans_page')->withQueryString();

        return Inertia::render('Inventaris/Index', [
            'items' => [
                'data' => $itemsPaginator->getCollection()->map(static function (InventoryItem $item) use ($bookedMap): array {
                    $booked = $bookedMap[$item->id] ?? 0;

                    return [
                        'public_id' => $item->public_id,
                        'name' => $item->name,
                        'description' => $item->description,
                        'total_units' => $item->total_units,
                        'condition' => $item->condition->value,
                        'booked_units' => $booked,
                        'available_units' => max(0, $item->total_units - $booked),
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
            'my_loans' => [
                'data' => $loansPaginator->getCollection()->map(static function (InventoryLoan $loan) use ($timezone): array {
                    return [
                        'public_id' => $loan->public_id,
                        'item_public_id' => $loan->item->public_id,
                        'item_name' => $loan->item->name,
                        'quantity' => $loan->quantity,
                        'start_date' => $loan->start_date->toDateString(),
                        'end_date' => $loan->end_date->toDateString(),
                        'purpose' => $loan->purpose,
                        'status' => $loan->status->value,
                        'decision_note' => $loan->decision_note,
                        'borrowed_at' => $loan->borrowed_at?->setTimezone($timezone)->toIso8601String(),
                        'returned_at' => $loan->returned_at?->setTimezone($timezone)->toIso8601String(),
                        'return_condition' => $loan->return_condition?->value,
                        'return_note' => $loan->return_note,
                        'created_at' => $loan->created_at?->setTimezone($timezone)->toIso8601String(),
                        'can' => [
                            'cancel' => $loan->status->canCancelByResident(),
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
                'q' => $search,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'can' => [
                'borrow' => $actor->can('create', InventoryLoan::class),
            ],
        ]);
    }

    public function show(Request $request, InventoryItem $inventoryItem): Response
    {
        Gate::authorize('view', $inventoryItem);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        [$startDate, $endDate] = $this->resolveDateRange($request, $today);

        $booked = $this->availabilityService->bookedUnits($inventoryItem, $startDate, $endDate);

        $schedules = InventoryLoan::query()
            ->where('item_id', $inventoryItem->id)
            ->whereIn('status', InventoryLoanStatus::occupyingValues())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->limit(50)
            ->get()
            ->map(static fn (InventoryLoan $loan): array => [
                'start_date' => $loan->start_date->toDateString(),
                'end_date' => $loan->end_date->toDateString(),
                'quantity' => $loan->quantity,
                'status' => $loan->status->value,
            ])
            ->values()
            ->all();

        return Inertia::render('Inventaris/Show', [
            'item' => [
                'public_id' => $inventoryItem->public_id,
                'name' => $inventoryItem->name,
                'description' => $inventoryItem->description,
                'total_units' => $inventoryItem->total_units,
                'condition' => $inventoryItem->condition->value,
                'booked_units' => $booked,
                'available_units' => max(0, $inventoryItem->total_units - $booked),
            ],
            'filters' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'booked_schedules' => $schedules,
            'can' => [
                'borrow' => $inventoryItem->is_active && $actor->can('create', InventoryLoan::class),
            ],
        ]);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveDateRange(Request $request, CarbonImmutable $today): array
    {
        $rawStart = $request->query('start_date');
        $rawEnd = $request->query('end_date');

        $startDate = $this->parseDate($rawStart) ?? $today;
        $endDate = $this->parseDate($rawEnd) ?? $startDate;

        if ($endDate->lt($startDate)) {
            $endDate = $startDate;
        }

        return [$startDate, $endDate];
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed !== null && $parsed->toDateString() === $value ? $parsed : null;
    }
}
