<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Bansos\Actions\CreateBansosProgram;
use App\Domain\Bansos\Actions\UpdateBansosProgram;
use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Models\HouseholdBansos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreBansosProgramRequest;
use App\Http\Requests\Pengurus\UpdateBansosProgramRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BansosProgramController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BansosProgram::class);

        /** @var User $viewer */
        $viewer = $request->user();

        $programs = BansosProgram::query()
            ->with('criteria')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $countsRaw = HouseholdBansos::query()
            ->selectRaw('program_id, status, COUNT(*) AS aggregate_count')
            ->groupBy('program_id', 'status')
            ->get();

        /** @var array<int, array<string, int>> $countsByProgram */
        $countsByProgram = [];

        foreach ($countsRaw as $row) {
            $programId = (int) $row->getAttribute('program_id');
            $rawStatus = $row->getAttribute('status');
            $status = $rawStatus instanceof BansosStatus ? $rawStatus->value : (string) $rawStatus;
            $count = (int) $row->getAttribute('aggregate_count');

            $countsByProgram[$programId][$status] = $count;
        }

        $programRows = $programs->map(static function (BansosProgram $program) use ($viewer, $countsByProgram): array {
            $counts = $countsByProgram[$program->id] ?? [];
            $diusulkan = $counts[BansosStatus::Diusulkan->value] ?? 0;
            $layak = $counts[BansosStatus::Layak->value] ?? 0;
            $tidakLayak = $counts[BansosStatus::TidakLayak->value] ?? 0;
            $penerima = $counts[BansosStatus::Penerima->value] ?? 0;

            return [
                'public_id' => $program->public_id,
                'name' => $program->name,
                'description' => $program->description,
                'is_active' => $program->is_active,
                'active_criteria_count' => $program->criteria->where('is_active', true)->count(),
                'criteria' => $program->criteria
                    ->map(static fn (BansosCriterion $criterion): array => [
                        'public_id' => $criterion->public_id,
                        'label' => $criterion->label,
                        'sort_order' => $criterion->sort_order,
                        'is_active' => $criterion->is_active,
                    ])
                    ->values()
                    ->all(),
                'status_counts' => [
                    'diusulkan' => $diusulkan,
                    'layak' => $layak,
                    'tidak_layak' => $tidakLayak,
                    'penerima' => $penerima,
                    'total' => $diusulkan + $layak + $tidakLayak + $penerima,
                ],
                'updated_at' => $program->updated_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
                'can' => [
                    'update' => $viewer->can('update', $program),
                    'view_eligibility' => $viewer->can('view', $program),
                ],
            ];
        })->values()->all();

        return Inertia::render('Pengurus/Bansos/Program', [
            'programs' => $programRows,
            'report_url' => route('pengurus.bansos.report', [], false),
            'can' => [
                'create' => $viewer->can('create', BansosProgram::class),
                'download_report' => $viewer->can('downloadReport', BansosProgram::class),
            ],
        ]);
    }

    public function store(
        StoreBansosProgramRequest $request,
        CreateBansosProgram $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, description?: string|null, is_active?: bool, criteria?: list<array{label: string, sort_order?: int, is_active?: bool}>} $validated */
        $validated = $request->validated();

        $action->execute($validated, $actor);

        return redirect()
            ->route('pengurus.bansos.programs.index')
            ->with('success', 'Program bansos berhasil ditambahkan.');
    }

    public function update(
        UpdateBansosProgramRequest $request,
        BansosProgram $bansosProgram,
        UpdateBansosProgram $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, description?: string|null, is_active: bool, criteria?: list<array{public_id?: string|null, label: string, sort_order?: int, is_active?: bool}>|null} $validated */
        $validated = $request->validated();

        $action->execute($bansosProgram, $validated, $actor);

        return back()->with('success', 'Program bansos berhasil diperbarui.');
    }
}
