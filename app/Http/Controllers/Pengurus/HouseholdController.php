<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Warga\Actions\CreateHouseholdAccount;
use App\Domain\Warga\Actions\RevealHouseholdKkNumber;
use App\Domain\Warga\Actions\UpdateHousehold;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\HouseholdDefaults;
use App\Domain\Warga\Services\HouseholdPresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\SearchHouseholdIdentityRequest;
use App\Http\Requests\Pengurus\StoreHouseholdRequest;
use App\Http\Requests\Pengurus\UpdateHouseholdRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HouseholdController extends Controller
{
    public function __construct(
        private readonly HouseholdPresenter $presenter,
        private readonly HouseholdDefaults $householdDefaults,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('viewAny', Household::class);

        if (
            $request->query->has('nik')
            || $request->query->has('kk_number')
            || $request->query->has('identity_number')
        ) {
            abort(400, 'Pencarian NIK atau No. KK tidak boleh melalui URL.');
        }

        $compactOnly = $actor->can('viewCompactOnly', Household::class);

        $search = is_string($request->query('q'))
            ? mb_substr(trim($request->query('q')), 0, 100)
            : '';

        $statusQuery = is_string($request->query('status')) ? trim($request->query('status')) : 'semua';
        $status = in_array($statusQuery, ['semua', ...HouseholdStatus::values()], true)
            ? $statusQuery
            : 'semua';

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $query = Household::query()
            ->with(['headOfFamily:id,household_id,full_name']);

        if (! $compactOnly) {
            $query
                ->with(['account:id,household_id,username'])
                ->withCount([
                    'residents as active_members_count' => static function ($residentQuery): void {
                        $residentQuery->where('status', ResidentStatus::Aktif->value);
                    },
                ]);
        }

        $paginator = $query
            ->when($status !== 'semua', static function ($builder) use ($status): void {
                $builder->where('status', $status);
            })
            ->when($search !== '', static function ($builder) use ($search): void {
                $escaped = addcslashes(Str::lower($search), '%_\\');
                $pattern = "%{$escaped}%";

                $builder->where(static function ($subQuery) use ($pattern): void {
                    $subQuery
                        ->whereRaw('lower(address) LIKE ?', [$pattern])
                        ->orWhereHas('residents', static function ($residentQuery) use ($pattern): void {
                            $residentQuery->whereRaw('lower(full_name) LIKE ?', [$pattern]);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = $paginator->getCollection()
            ->map(fn (Household $household): array => $this->presenter->presentListRow($household, $actor, $compactOnly))
            ->values()
            ->all();

        return Inertia::render('Pengurus/Kk/Index', [
            'households' => [
                'data' => $rows,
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
            'compact_mode' => $compactOnly,
            'household_defaults' => $this->householdDefaults->values(),
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'identity_search' => [
                'performed' => false,
                'matched_by' => null,
            ],
            'can' => [
                'create' => $actor->can('create', Household::class),
                'search_identity' => $actor->can('searchByIdentity', Household::class),
            ],
        ]);
    }

    public function searchByIdentity(SearchHouseholdIdentityRequest $request, BlindIndex $blindIndex): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validated();
        $bidx = $blindIndex->compute((string) $validated['identity_number']);

        $matchedBy = null;

        $baseQuery = Household::query()
            ->with([
                'headOfFamily:id,household_id,full_name',
                'account:id,household_id,username',
            ])
            ->withCount([
                'residents as active_members_count' => static function ($residentQuery): void {
                    $residentQuery->where('status', ResidentStatus::Aktif->value);
                },
            ]);

        $byKk = (clone $baseQuery)
            ->where('kk_number_bidx', $bidx)
            ->get();

        if ($byKk->isNotEmpty()) {
            $results = $byKk;
            $matchedBy = 'kk_number';
        } else {
            $byNik = (clone $baseQuery)
                ->whereHas('residents', static function ($residentQuery) use ($bidx): void {
                    $residentQuery->where('nik_bidx', $bidx);
                })
                ->get();

            $results = $byNik;

            if ($byNik->isNotEmpty()) {
                $matchedBy = 'nik';
            }
        }

        $rows = $results
            ->map(fn (Household $household): array => $this->presenter->presentListRow($household, $actor, compactOnly: false))
            ->values()
            ->all();

        $total = count($rows);

        return Inertia::render('Pengurus/Kk/Index', [
            'households' => [
                'data' => $rows,
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 20,
                    'total' => $total,
                ],
                'links' => [
                    'prev' => null,
                    'next' => null,
                ],
            ],
            'compact_mode' => false,
            'household_defaults' => $this->householdDefaults->values(),
            'filters' => [
                'q' => '',
                'status' => 'semua',
            ],
            'identity_search' => [
                'performed' => true,
                'matched_by' => $matchedBy,
            ],
            'can' => [
                'create' => $actor->can('create', Household::class),
                'search_identity' => $actor->can('searchByIdentity', Household::class),
            ],
        ]);
    }

    public function store(StoreHouseholdRequest $request, CreateHouseholdAccount $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validated();

        /** @var array<string, mixed> $headData */
        $headData = $validated['head'];

        $created = $action->handle(
            householdData: $validated,
            headData: $headData,
            username: (string) $validated['username'],
            actor: $actor,
        );

        return to_route('pengurus.kk.show', ['household' => $created->household])
            ->with('success', "KK dan akun {$created->createdAccount->user->username} berhasil dibuat. Simpan kata sandi sementara; sandi hanya tampil sekali.")
            ->with('secret', $created->createdAccount->temporaryPassword);
    }

    public function show(Request $request, Household $household, ArrearsCalculator $arrearsCalculator): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('viewDetail', $household);

        $household->load([
            'account:id,public_id,household_id,username,is_active',
            'account.userRoles',
            'residents' => static function ($query): void {
                $query
                    ->orderByRaw("CASE WHEN family_relationship = 'kepala_keluarga' AND status = 'aktif' THEN 0 ELSE 1 END")
                    ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                    ->orderBy('full_name');
            },
        ]);

        $events = PopulationEvent::query()
            ->where(static function ($query) use ($household): void {
                $query
                    ->where('household_id', $household->getKey())
                    ->orWhere('from_household_id', $household->getKey())
                    ->orWhere('to_household_id', $household->getKey());
            })
            ->with([
                'resident:id,public_id,full_name',
                'fromHousehold:id,public_id',
                'toHousehold:id,public_id',
                'recordedBy:id,username',
            ])
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PopulationEvent $event): array => $this->presenter->presentPopulationEvent($event))
            ->values()
            ->all();

        $residents = $household->residents
            ->map(fn (Resident $resident): array => $this->presenter->presentResident($resident, $actor, forPengurus: true))
            ->values()
            ->all();

        $activeResidentsCount = $household->residents
            ->where('status', ResidentStatus::Aktif)
            ->count();
        $hasActiveHead = $household->residents
            ->contains(static fn (Resident $resident): bool => $resident->status === ResidentStatus::Aktif
                && $resident->family_relationship === FamilyRelationship::KepalaKeluarga);

        $canTransferAccount = $actor->can('transferAccount', $household)
            && $household->status === HouseholdStatus::Aktif
            && $household->account !== null
            && ! $household->account->isKetua()
            && $hasActiveHead
            && $activeResidentsCount >= 2;

        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $asOfMonth = Date::now($timezone)->startOfMonth();
        $arrears = $arrearsCalculator->calculateForHousehold($household, $asOfMonth);

        return Inertia::render('Pengurus/Kk/Show', [
            'household' => $this->presenter->presentDetail($household),
            'residents' => $residents,
            'population_events' => $events,
            'dues_summary' => [
                'billing_start_month' => $household->billing_start_month->format('Y-m'),
                'as_of_month' => $asOfMonth->format('Y-m'),
                'total_arrears_months' => $arrears['total_arrears_months'],
                'total_arrears_amount' => $arrears['total_arrears_amount'],
                'by_type' => array_values(array_map(
                    static fn (array $item): array => [
                        'dues_type_public_id' => $item['dues_type_public_id'],
                        'dues_type_name' => $item['dues_type_name'],
                        'unpaid_months' => $item['unpaid_months'],
                        'unpaid_count' => $item['unpaid_count'],
                        'arrears_amount' => $item['arrears_amount'],
                    ],
                    $arrears['by_type'],
                )),
            ],
            'can' => [
                'update_household' => $actor->can('update', $household),
                'create_resident' => $actor->can('create', [Resident::class, $household]),
                'record_mutation' => $actor->can('mutate', $household),
                'transfer_account' => $canTransferAccount,
                'reveal_kk' => $actor->can('revealKkNumberAsPengurus', $household),
                'update_billing_start' => $actor->can('updateBillingStart', $household),
            ],
        ]);
    }

    public function update(UpdateHouseholdRequest $request, Household $household, UpdateHousehold $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->handle($household, $request->validated(), $actor);

        return to_route('pengurus.kk.show', ['household' => $household])
            ->with('success', 'Data KK berhasil diperbarui.');
    }

    public function revealKkNumber(Request $request, Household $household, RevealHouseholdKkNumber $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('revealKkNumberAsPengurus', $household);

        $kkNumber = $action->handle($household, $actor);

        return response()
            ->json([
                'value' => $kkNumber,
                'expires_in_seconds' => 30,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
