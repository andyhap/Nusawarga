<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\RecordCashEntry;
use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\CashBalanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreCashEntryRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CashBookController extends Controller
{
    public function index(Request $request, CashBalanceService $balanceService): Response
    {
        Gate::authorize('viewAny', CashEntry::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $now = Date::now($timezone);
        $today = $now->toDateString();
        $currentMonth = $now->startOfMonth();

        $monthFilter = trim((string) $request->query('month', $currentMonth->format('Y-m')));

        if (preg_match('/^\d{4}-\d{2}$/', $monthFilter) !== 1) {
            $monthFilter = $currentMonth->format('Y-m');
        }

        $selectedMonth = CarbonImmutable::createFromFormat('!Y-m', $monthFilter)->startOfMonth();
        $postFilter = trim((string) $request->query('post', 'semua'));
        $directionFilter = trim((string) $request->query('direction', 'semua'));
        $categoryFilter = trim((string) $request->query('category', ''));

        if (! in_array($directionFilter, ['semua', ...CashDirection::values()], true)) {
            $directionFilter = 'semua';
        }

        $duesTypes = DuesType::query()->orderBy('name')->get();
        $categories = CashCategory::query()
            ->where('is_active', true)
            ->orderBy('direction')
            ->orderBy('name')
            ->get();

        $selectedDuesType = ($postFilter !== 'semua' && $postFilter !== 'umum')
            ? $duesTypes->firstWhere('public_id', $postFilter)
            : null;
        $selectedCategory = $categoryFilter !== ''
            ? $categories->firstWhere('public_id', $categoryFilter)
            : null;

        if ($postFilter !== 'semua' && $postFilter !== 'umum' && $selectedDuesType === null) {
            $postFilter = 'semua';
        }

        // Hitung saldo berjalan secara kronologis di bulan terpilih berdasarkan seluruh entri sebelum bulan tersebut
        $openingBalance = $balanceService->balanceBefore($selectedMonth);

        $monthEntries = CashEntry::query()
            ->with(['duesType', 'category', 'recorder.household'])
            ->whereDate('entry_date', '>=', $selectedMonth->toDateString())
            ->whereDate('entry_date', '<=', $selectedMonth->endOfMonth()->toDateString())
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $reversedIds = DB::table('cash_entries')
            ->whereNotNull('reverses_entry_id')
            ->pluck('reverses_entry_id')
            ->mapWithKeys(static fn (mixed $id): array => [(int) $id => true])
            ->all();

        $running = $openingBalance;
        $runningMap = [];

        foreach ($monthEntries as $entry) {
            $running += $entry->direction === CashDirection::Masuk ? $entry->amount : -$entry->amount;
            $runningMap[$entry->id] = $running;
        }

        $filtered = $monthEntries->filter(static function (CashEntry $entry) use (
            $postFilter,
            $selectedDuesType,
            $directionFilter,
            $selectedCategory,
        ): bool {
            if ($postFilter === 'umum' && $entry->dues_type_id !== null) {
                return false;
            }

            if ($selectedDuesType !== null && $entry->dues_type_id !== $selectedDuesType->id) {
                return false;
            }

            if ($directionFilter !== 'semua' && $entry->direction->value !== $directionFilter) {
                return false;
            }

            if ($selectedCategory !== null && $entry->category_id !== $selectedCategory->id) {
                return false;
            }

            return true;
        })->reverse()->values();

        $perPage = 25;
        $currentPage = max(1, (int) $request->query('page', '1'));
        $total = $filtered->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $pageItems = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $canCreate = $actor->can('create', CashEntry::class);

        $rows = $pageItems->map(static fn (CashEntry $entry): array => [
            'public_id' => $entry->public_id,
            'entry_date' => $entry->entry_date->toDateString(),
            'direction' => $entry->direction->value,
            'amount' => $entry->amount,
            'running_balance' => $runningMap[$entry->id] ?? $openingBalance,
            'post_public_id' => $entry->duesType?->public_id,
            'post_name' => $entry->duesType !== null ? $entry->duesType->name : 'Umum',
            'category_public_id' => $entry->category?->public_id,
            'category_name' => $entry->category?->name,
            'description' => $entry->description,
            'source' => $entry->source->value,
            'receipt_url' => $entry->receipt_path !== null
                ? route('files.show', ['module' => 'nota', 'publicId' => $entry->public_id], false)
                : null,
            'recorded_by_name' => $entry->recorder->displayName(),
            'created_at' => $entry->created_at->setTimezone($timezone)->toIso8601String(),
            'can' => [
                'reverse' => $canCreate
                    && $entry->source === CashEntrySource::Manual
                    && ! isset($reversedIds[$entry->id]),
            ],
        ])->all();

        $balances = $balanceService->balances();
        $prevUrl = $currentPage > 1 ? $request->fullUrlWithQuery(['page' => $currentPage - 1]) : null;
        $nextUrl = $currentPage < $lastPage ? $request->fullUrlWithQuery(['page' => $currentPage + 1]) : null;

        return Inertia::render('Pengurus/Kas/Index', [
            'balances' => $balances,
            'month_summary' => [
                'month' => $monthFilter,
                'opening_balance' => $openingBalance,
                'closing_balance' => $running,
                'is_locked' => $balanceService->isMonthLocked($selectedMonth),
            ],
            'entries' => [
                'data' => $rows,
                'meta' => [
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $total,
                ],
                'links' => [
                    'prev' => $prevUrl,
                    'next' => $nextUrl,
                ],
            ],
            'categories' => $categories->map(static fn (CashCategory $cat): array => [
                'public_id' => $cat->public_id,
                'name' => $cat->name,
                'direction' => $cat->direction->value,
            ])->values()->all(),
            'posts' => [
                ['public_id' => null, 'name' => 'Umum'],
                ...$duesTypes->map(static fn (DuesType $type): array => [
                    'public_id' => $type->public_id,
                    'name' => $type->name,
                ])->values()->all(),
            ],
            'upload_rules' => [
                'max_files' => 1,
                'max_kb' => 2048,
                'mimes' => RecordCashEntry::ALLOWED_RECEIPT_MIMES,
            ],
            'today' => $today,
            'filters' => [
                'month' => $monthFilter,
                'post' => $postFilter,
                'direction' => $directionFilter,
                'category' => $selectedCategory !== null ? $selectedCategory->public_id : '',
            ],
            'can' => [
                'create' => $canCreate,
            ],
        ]);
    }

    public function store(StoreCashEntryRequest $request, RecordCashEntry $action): RedirectResponse
    {
        Gate::authorize('create', CashEntry::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{
         *   entry_date: string,
         *   reverses_entry_public_id?: string|null,
         *   direction?: string|null,
         *   amount?: int|null,
         *   dues_type_public_id?: string|null,
         *   category_public_id?: string|null,
         *   description: string
         * } $validated
         */
        $validated = $request->validated();

        $reversesEntryId = ! empty($validated['reverses_entry_public_id'])
            ? (int) CashEntry::query()->where('public_id', $validated['reverses_entry_public_id'])->value('id')
            : null;
        $duesTypeId = ! empty($validated['dues_type_public_id'])
            ? (int) DuesType::query()->where('public_id', $validated['dues_type_public_id'])->value('id')
            : null;
        $categoryId = ! empty($validated['category_public_id'])
            ? (int) CashCategory::query()->where('public_id', $validated['category_public_id'])->value('id')
            : null;

        $action->execute([
            'entry_date' => $validated['entry_date'],
            'direction' => $validated['direction'] ?? null,
            'amount' => isset($validated['amount']) ? (int) $validated['amount'] : null,
            'dues_type_id' => $duesTypeId,
            'category_id' => $categoryId,
            'description' => $validated['description'],
            'reverses_entry_id' => $reversesEntryId,
        ], $actor, $request->file('receipt'));

        $message = $reversesEntryId !== null
            ? 'Entri pembalik kas berhasil dicatat.'
            : 'Transaksi kas berhasil dicatat.';

        return to_route('pengurus.kas.index', [
            'month' => substr($validated['entry_date'], 0, 7),
        ])->with('success', $message);
    }
}
