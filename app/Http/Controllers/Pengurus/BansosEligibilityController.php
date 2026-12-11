<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Bansos\Actions\UpsertHouseholdBansos;
use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Models\HouseholdBansos;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\UpsertHouseholdBansosRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BansosEligibilityController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request, BansosProgram $bansosProgram): Response
    {
        Gate::authorize('view', $bansosProgram);

        /** @var User $viewer */
        $viewer = $request->user();

        $bansosProgram->load('criteria');

        $statusFilter = is_string($request->query('status')) ? trim($request->query('status')) : 'semua';
        $allowedStatuses = array_merge(['semua'], BansosStatus::values());

        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'semua';
        }

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $paginator = HouseholdBansos::query()
            ->where('program_id', $bansosProgram->id)
            ->with([
                'household:id,public_id,kk_number_last4,address',
                'household.headOfFamily:id,household_id,full_name',
                'decider:id,username,household_id',
                'decider.household:id',
                'decider.household.headOfFamily:id,household_id,full_name',
                'criterionChecks',
            ])
            ->when($statusFilter !== 'semua', static function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($search !== '', static function ($query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $pattern = '%'.$escaped.'%';

                $query->whereHas('household', static function ($householdQuery) use ($pattern): void {
                    $householdQuery->where('address', 'ilike', $pattern)
                        ->orWhereHas('headOfFamily', static function ($residentQuery) use ($pattern): void {
                            $residentQuery->where('full_name', 'ilike', $pattern);
                        });
                });
            })
            ->orderByDesc('decided_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $countsRaw = HouseholdBansos::query()
            ->where('program_id', $bansosProgram->id)
            ->selectRaw('status, COUNT(*) AS aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status')
            ->all();

        $diusulkan = (int) ($countsRaw[BansosStatus::Diusulkan->value] ?? 0);
        $layak = (int) ($countsRaw[BansosStatus::Layak->value] ?? 0);
        $tidakLayak = (int) ($countsRaw[BansosStatus::TidakLayak->value] ?? 0);
        $penerima = (int) ($countsRaw[BansosStatus::Penerima->value] ?? 0);

        $allCriteria = $bansosProgram->criteria;
        $activeCriteriaIds = $allCriteria
            ->filter(static fn (BansosCriterion $criterion): bool => $criterion->is_active)
            ->pluck('id')
            ->all();
        $totalActiveCriteria = count($activeCriteriaIds);

        $canManage = $viewer->can('manageEligibility', BansosProgram::class);

        $entriesData = $paginator->getCollection()
            ->map(static function (HouseholdBansos $record) use ($allCriteria, $activeCriteriaIds, $totalActiveCriteria, $canManage): array {
                $checksByCriterionId = $record->criterionChecks->keyBy('criterion_id');

                $criteriaChecks = $allCriteria
                    ->filter(static fn (BansosCriterion $criterion): bool => $criterion->is_active || $checksByCriterionId->has($criterion->id))
                    ->map(static function (BansosCriterion $criterion) use ($checksByCriterionId): array {
                        $check = $checksByCriterionId->get($criterion->id);

                        return [
                            'criterion_public_id' => $criterion->public_id,
                            'label' => $criterion->label,
                            'is_active' => $criterion->is_active,
                            'is_met' => $check !== null && $check->is_met,
                        ];
                    })
                    ->values()
                    ->all();

                $metActiveCount = $record->criterionChecks
                    ->filter(static fn ($check): bool => $check->is_met && in_array($check->criterion_id, $activeCriteriaIds, true))
                    ->count();

                return [
                    'public_id' => $record->public_id,
                    'household_public_id' => $record->household->public_id,
                    'head_name' => $record->household->headOfFamily->full_name ?? '-',
                    'kk_number_masked' => $record->household->maskedKkNumber()['masked'],
                    'address' => $record->household->address,
                    'status' => $record->status->value,
                    'note' => $record->note,
                    'met_criteria_count' => $metActiveCount,
                    'total_active_criteria' => $totalActiveCriteria,
                    'criteria_checks' => $criteriaChecks,
                    'decided_by_name' => $record->decider->displayName(),
                    'decided_at' => $record->decided_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'can' => [
                        'update' => $canManage,
                    ],
                ];
            })
            ->values()
            ->all();

        $existingHouseholdIds = HouseholdBansos::query()
            ->where('program_id', $bansosProgram->id)
            ->pluck('household_id')
            ->all();

        $householdOptions = Household::query()
            ->where('status', HouseholdStatus::Aktif->value)
            ->with('headOfFamily:id,household_id,full_name')
            ->orderBy('address')
            ->orderBy('id')
            ->get(['id', 'public_id', 'kk_number_last4', 'address'])
            ->map(static fn (Household $household): array => [
                'public_id' => $household->public_id,
                'head_name' => $household->headOfFamily->full_name ?? '-',
                'kk_number_masked' => $household->maskedKkNumber()['masked'],
                'address' => $household->address,
                'has_record' => in_array($household->id, $existingHouseholdIds, true),
            ])
            ->values()
            ->all();

        $reportParams = ['program' => $bansosProgram->public_id];

        if ($statusFilter !== 'semua') {
            $reportParams['status'] = $statusFilter;
        }

        return Inertia::render('Pengurus/Bansos/Kelayakan', [
            'program' => [
                'public_id' => $bansosProgram->public_id,
                'name' => $bansosProgram->name,
                'description' => $bansosProgram->description,
                'is_active' => $bansosProgram->is_active,
                'criteria' => $allCriteria
                    ->map(static fn (BansosCriterion $criterion): array => [
                        'public_id' => $criterion->public_id,
                        'label' => $criterion->label,
                        'sort_order' => $criterion->sort_order,
                        'is_active' => $criterion->is_active,
                    ])
                    ->values()
                    ->all(),
            ],
            'entries' => [
                'data' => $entriesData,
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
            'household_options' => $householdOptions,
            'filters' => [
                'status' => $statusFilter,
                'q' => $search,
            ],
            'status_counts' => [
                'diusulkan' => $diusulkan,
                'layak' => $layak,
                'tidak_layak' => $tidakLayak,
                'penerima' => $penerima,
                'total' => $diusulkan + $layak + $tidakLayak + $penerima,
            ],
            'report_url' => route('pengurus.bansos.report', $reportParams, false),
            'can' => [
                'manage_eligibility' => $canManage,
                'download_report' => $viewer->can('downloadReport', BansosProgram::class),
            ],
        ]);
    }

    public function upsert(
        UpsertHouseholdBansosRequest $request,
        Household $household,
        UpsertHouseholdBansos $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{program_public_id: string, status: string, note?: string|null, criteria?: list<array{criterion_public_id: string, is_met: bool}>} $validated */
        $validated = $request->validated();

        $program = BansosProgram::query()
            ->where('public_id', $validated['program_public_id'])
            ->firstOrFail();

        $action->execute($household, $program, $validated, $actor);

        return back()->with('success', 'Status kelayakan bansos KK berhasil disimpan.');
    }
}
