<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\RecordDuesPayment;
use App\Domain\Keuangan\Actions\VoidDuesPayment;
use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreDuesPaymentRequest;
use App\Http\Requests\Pengurus\VoidDuesPaymentRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DuesPaymentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DuesPayment::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $now = Date::now($timezone);
        $today = $now->toDateString();
        $currentMonth = $now->startOfMonth();

        $householdFilter = trim((string) $request->query('household', ''));
        $duesTypeFilter = trim((string) $request->query('dues_type', ''));
        $monthFilter = trim((string) $request->query('month', ''));
        $statusFilter = trim((string) $request->query('status', 'semua'));

        if (! in_array($statusFilter, ['semua', ...DuesPaymentStatus::values()], true)) {
            $statusFilter = 'semua';
        }

        $households = Household::query()
            ->with('headOfFamily')
            ->where('status', HouseholdStatus::Aktif->value)
            ->orderBy('id')
            ->get();

        $duesTypes = DuesType::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $selectedHousehold = $householdFilter !== ''
            ? $households->firstWhere('public_id', $householdFilter)
            : null;
        $selectedDuesType = $duesTypeFilter !== ''
            ? $duesTypes->firstWhere('public_id', $duesTypeFilter)
            : null;

        $query = DuesPayment::query()
            ->with([
                'batch',
                'household.headOfFamily',
                'duesType',
                'recorder.household',
                'voider.household',
                'replacesPayment',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($selectedHousehold !== null) {
            $query->where('household_id', $selectedHousehold->id);
        }

        if ($selectedDuesType !== null) {
            $query->where('dues_type_id', $selectedDuesType->id);
        }

        if ($monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $monthFilter) === 1) {
            $query->whereDate('period_month', "{$monthFilter}-01");
        } else {
            $monthFilter = '';
        }

        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $paginator = $query->paginate(20)->withQueryString();

        $monthGrid = ($selectedHousehold !== null && $selectedDuesType !== null)
            ? $this->buildMonthGrid($selectedHousehold, $selectedDuesType, $currentMonth)
            : [];

        return Inertia::render('Pengurus/Iuran/Pembayaran', [
            'payments' => [
                'data' => $paginator->getCollection()->map(static fn (DuesPayment $payment): array => [
                    'public_id' => $payment->public_id,
                    'batch_public_id' => $payment->batch->public_id,
                    'household_public_id' => $payment->household->public_id,
                    'household_head_name' => $payment->household->headOfFamily !== null
                        ? $payment->household->headOfFamily->full_name
                        : "KK {$payment->household->kk_number_last4}",
                    'household_address' => $payment->household->address,
                    'dues_type_public_id' => $payment->duesType->public_id,
                    'dues_type_name' => $payment->duesType->name,
                    'period_month' => $payment->periodMonthString(),
                    'paid_on' => $payment->batch->paid_on->toDateString(),
                    'method' => $payment->batch->method->value,
                    'kind' => $payment->kind->value,
                    'amount' => $payment->amount,
                    'note' => $payment->note,
                    'status' => $payment->status->value,
                    'recorded_by_name' => $payment->recorder->displayName(),
                    'is_self_household' => $payment->is_self_household,
                    'voided_by_name' => $payment->voider?->displayName(),
                    'voided_at' => $payment->voided_at?->setTimezone($timezone)->toIso8601String(),
                    'void_reason' => $payment->void_reason,
                    'replaces_payment_public_id' => $payment->replacesPayment?->public_id,
                    'created_at' => $payment->created_at?->setTimezone($timezone)->toIso8601String(),
                    'can' => [
                        'void' => $payment->isActive() && $actor->can('void', $payment),
                    ],
                ])->values()->all(),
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
            'households' => $households->map(static fn (Household $household): array => [
                'public_id' => $household->public_id,
                'head_name' => $household->headOfFamily !== null
                    ? $household->headOfFamily->full_name
                    : "KK {$household->kk_number_last4}",
                'address' => $household->address,
                'billing_start_month' => $household->billing_start_month->format('Y-m'),
            ])->values()->all(),
            'dues_types' => $duesTypes->map(static fn (DuesType $type): array => [
                'public_id' => $type->public_id,
                'name' => $type->name,
                'is_active' => $type->is_active,
            ])->values()->all(),
            'month_grid' => $monthGrid,
            'today' => $today,
            'current_month' => $currentMonth->format('Y-m'),
            'filters' => [
                'household' => $selectedHousehold !== null ? $selectedHousehold->public_id : '',
                'dues_type' => $selectedDuesType !== null ? $selectedDuesType->public_id : '',
                'month' => $monthFilter,
                'status' => $statusFilter,
            ],
            'can' => [
                'record' => $actor->can('create', DuesPayment::class),
            ],
        ]);
    }

    public function store(StoreDuesPaymentRequest $request, RecordDuesPayment $action): RedirectResponse
    {
        Gate::authorize('create', DuesPayment::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{
         *   household_public_id: string,
         *   paid_on: string,
         *   method: string,
         *   kind: string,
         *   note?: string|null,
         *   items: list<array{dues_type_public_id: string, period_month: string}>
         * } $validated
         */
        $validated = $request->validated();

        /** @var Household $household */
        $household = Household::query()
            ->where('public_id', $validated['household_public_id'])
            ->firstOrFail();

        $typePublicIds = array_values(array_unique(array_map(
            static fn (array $item): string => $item['dues_type_public_id'],
            $validated['items'],
        )));

        /** @var array<string, int> $typeIdMap */
        $typeIdMap = DuesType::query()
            ->whereIn('public_id', $typePublicIds)
            ->pluck('id', 'public_id')
            ->all();

        $items = array_map(
            static fn (array $item): array => [
                'dues_type_id' => (int) ($typeIdMap[$item['dues_type_public_id']] ?? 0),
                'period_month' => $item['period_month'],
            ],
            $validated['items'],
        );

        $action->execute([
            'household_id' => $household->id,
            'paid_on' => $validated['paid_on'],
            'method' => $validated['method'],
            'kind' => $validated['kind'],
            'note' => $validated['note'] ?? null,
            'items' => $items,
        ], $actor);

        $message = $validated['kind'] === DuesPaymentKind::Keringanan->value
            ? 'Keringanan iuran berhasil dicatat.'
            : 'Pembayaran iuran berhasil dicatat dan masuk ke buku kas.';

        return to_route('pengurus.iuran.pembayaran.index', [
            'household' => $household->public_id,
        ])->with('success', $message);
    }

    public function void(
        VoidDuesPaymentRequest $request,
        DuesPayment $duesPayment,
        VoidDuesPayment $action,
    ): RedirectResponse {
        Gate::authorize('void', $duesPayment);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{
         *   void_reason: string,
         *   replacement?: array{
         *     paid_on: string,
         *     method: string,
         *     kind: string,
         *     note?: string|null,
         *     dues_type_public_id?: string|null,
         *     period_month?: string|null
         *   }|null
         * } $validated
         */
        $validated = $request->validated();

        $replacement = null;

        if (isset($validated['replacement'])) {
            $replacementTypeId = null;

            if (! empty($validated['replacement']['dues_type_public_id'])) {
                $replacementTypeId = (int) DuesType::query()
                    ->where('public_id', $validated['replacement']['dues_type_public_id'])
                    ->value('id');
            }

            $replacement = [
                'paid_on' => $validated['replacement']['paid_on'],
                'method' => $validated['replacement']['method'],
                'kind' => $validated['replacement']['kind'],
                'note' => $validated['replacement']['note'] ?? null,
                'dues_type_id' => $replacementTypeId,
                'period_month' => $validated['replacement']['period_month'] ?? null,
            ];
        }

        $action->execute(
            payment: $duesPayment,
            voidReason: $validated['void_reason'],
            actor: $actor,
            replacement: $replacement,
        );

        $message = $replacement !== null
            ? 'Pembayaran dibatalkan dan entri pengganti berhasil dicatat.'
            : 'Pembayaran berhasil dibatalkan.';

        return to_route('pengurus.iuran.pembayaran.index')
            ->with('success', $message);
    }

    /**
     * @return list<array{period_month: string, status: string, rate_amount: int|null, selectable: bool}>
     */
    private function buildMonthGrid(Household $household, DuesType $duesType, CarbonImmutable $currentMonth): array
    {
        $start = $household->billing_start_month->startOfMonth();
        $end = $currentMonth->addMonths(6)->startOfMonth();

        if ($start->gt($end)) {
            $end = $start;
        }

        $approvedRates = DuesRate::query()
            ->where('dues_type_id', $duesType->id)
            ->where('status', DuesRateStatus::Disetujui->value)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        /** @var array<string, DuesPaymentKind> $activePayments */
        $activePayments = DuesPayment::query()
            ->where('household_id', $household->id)
            ->where('dues_type_id', $duesType->id)
            ->where('status', DuesPaymentStatus::Aktif->value)
            ->whereDate('period_month', '>=', $start->toDateString())
            ->whereDate('period_month', '<=', $end->toDateString())
            ->get()
            ->mapWithKeys(static fn (DuesPayment $payment): array => [
                $payment->periodMonthString() => $payment->kind,
            ])
            ->all();

        $cells = [];
        $cursor = $start;

        while ($cursor->lte($end)) {
            $monthString = $cursor->format('Y-m');
            $monthDate = $cursor->toDateString();

            /** @var DuesRate|null $effectiveRate */
            $effectiveRate = $approvedRates->first(
                static fn (DuesRate $rate): bool => $rate->effective_from->toDateString() <= $monthDate,
            );

            $kind = $activePayments[$monthString] ?? null;
            $status = match ($kind) {
                DuesPaymentKind::Bayar => 'lunas',
                DuesPaymentKind::Keringanan => 'keringanan',
                default => 'belum',
            };

            $rateAmount = $effectiveRate?->amount;

            $cells[] = [
                'period_month' => $monthString,
                'status' => $status,
                'rate_amount' => $rateAmount,
                'selectable' => $status === 'belum' && $rateAmount !== null,
            ];

            $cursor = $cursor->addMonth();
        }

        return $cells;
    }
}
