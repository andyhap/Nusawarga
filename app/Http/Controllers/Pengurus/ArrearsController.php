<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ArrearsController extends Controller
{
    public function index(Request $request, ArrearsCalculator $arrearsCalculator): Response
    {
        Gate::authorize('viewAny', DuesPayment::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $asOfMonth = Date::now($timezone)->startOfMonth();

        $duesTypeFilter = trim((string) $request->query('dues_type', ''));
        $statusFilter = trim((string) $request->query('status', 'semua'));
        $search = trim((string) $request->query('q', ''));

        if (! in_array($statusFilter, ['semua', 'menunggak', 'lunas'], true)) {
            $statusFilter = 'semua';
        }

        $activeTypes = DuesType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedType = $duesTypeFilter !== ''
            ? $activeTypes->firstWhere('public_id', $duesTypeFilter)
            : null;

        $arrearsData = $arrearsCalculator->calculateForAllActiveHouseholds(
            asOfMonth: $asOfMonth,
            duesTypeId: $selectedType?->id,
        );

        $households = Household::query()
            ->with('headOfFamily')
            ->where('status', HouseholdStatus::Aktif->value)
            ->orderBy('id')
            ->get();

        /** @var array<int, bool> $selfRecordedHouseholdIds */
        $selfRecordedHouseholdIds = DuesPayment::query()
            ->where('status', DuesPaymentStatus::Aktif->value)
            ->where('is_self_household', true)
            ->distinct()
            ->pluck('household_id')
            ->mapWithKeys(static fn (int $id): array => [$id => true])
            ->all();

        $canRecord = $actor->can('create', DuesPayment::class);

        $allRows = $households->map(static function (Household $household) use (
            $arrearsData,
            $selfRecordedHouseholdIds,
            $actor,
            $canRecord,
        ): array {
            $entry = $arrearsData['by_household'][$household->id] ?? null;
            $byType = $entry !== null
                ? array_values(array_map(
                    static fn (array $item): array => [
                        'dues_type_public_id' => $item['dues_type_public_id'],
                        'dues_type_name' => $item['dues_type_name'],
                        'unpaid_months' => $item['unpaid_months'],
                        'unpaid_count' => $item['unpaid_count'],
                        'arrears_amount' => $item['arrears_amount'],
                    ],
                    $entry['by_type'],
                ))
                : [];

            return [
                'household_public_id' => $household->public_id,
                'head_name' => $household->headOfFamily !== null
                    ? $household->headOfFamily->full_name
                    : "KK {$household->kk_number_last4}",
                'address' => $household->address,
                'billing_start_month' => $household->billing_start_month->format('Y-m'),
                'total_arrears_months' => $entry !== null ? $entry['total_arrears_months'] : 0,
                'total_arrears_amount' => $entry !== null ? $entry['total_arrears_amount'] : 0,
                'has_self_recorded_payment' => isset($selfRecordedHouseholdIds[$household->id]),
                'by_type' => $byType,
                'can' => [
                    'record_payment' => $canRecord,
                    'update_billing_start' => $actor->can('updateBillingStart', $household),
                    'view_household' => $actor->can('viewDetail', $household),
                ],
            ];
        });

        $totalHouseholds = $allRows->count();
        $householdsWithArrears = $allRows->filter(
            static fn (array $row): bool => $row['total_arrears_months'] > 0,
        )->count();
        $householdsUpToDate = $totalHouseholds - $householdsWithArrears;

        $filtered = $allRows;

        if ($statusFilter === 'menunggak') {
            $filtered = $filtered->filter(
                static fn (array $row): bool => $row['total_arrears_months'] > 0,
            );
        } elseif ($statusFilter === 'lunas') {
            $filtered = $filtered->filter(
                static fn (array $row): bool => $row['total_arrears_months'] === 0,
            );
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(
                static fn (array $row): bool => str_contains(mb_strtolower($row['head_name']), $needle)
                    || str_contains(mb_strtolower($row['address']), $needle),
            );
        }

        $filtered = $filtered->sortByDesc('total_arrears_amount')->values();

        $perPage = 20;
        $currentPage = max(1, (int) $request->query('page', '1'));
        $sliced = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values()->all();

        $paginator = (new LengthAwarePaginator(
            items: $sliced,
            total: $filtered->count(),
            perPage: $perPage,
            currentPage: $currentPage,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        ));

        return Inertia::render('Pengurus/Iuran/Tunggakan', [
            'summary' => [
                'total_households' => $totalHouseholds,
                'households_with_arrears' => $householdsWithArrears,
                'households_up_to_date' => $householdsUpToDate,
                'total_arrears_amount' => $arrearsData['total_arrears_amount'],
                'total_arrears_months' => $arrearsData['total_arrears_months'],
                'as_of_month' => $asOfMonth->format('Y-m'),
            ],
            'rows' => [
                'data' => $paginator->items(),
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
            'dues_types' => $activeTypes->map(static fn (DuesType $type): array => [
                'public_id' => $type->public_id,
                'name' => $type->name,
                'is_active' => $type->is_active,
            ])->values()->all(),
            'filters' => [
                'dues_type' => $selectedType !== null ? $selectedType->public_id : '',
                'status' => $statusFilter,
                'q' => $search,
            ],
            'can' => [
                'record_payment' => $canRecord,
            ],
        ]);
    }
}
