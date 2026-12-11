<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\CreateDuesType;
use App\Domain\Keuangan\Actions\UpdateDuesType;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreDuesTypeRequest;
use App\Http\Requests\Pengurus\UpdateDuesTypeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DuesTypeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DuesType::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $currentMonth = Date::now($timezone)->startOfMonth();
        $currentMonthString = $currentMonth->format('Y-m');
        $currentMonthDate = $currentMonth->toDateString();

        $duesTypes = DuesType::query()
            ->with(['rates.proposer.household', 'rates.approver.household'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $pendingRatesTotal = 0;

        $rows = $duesTypes->map(function (DuesType $type) use (
            $actor,
            $timezone,
            $currentMonthDate,
            &$pendingRatesTotal,
        ): array {
            /** @var DuesRate|null $currentRate */
            $currentRate = $type->rates
                ->filter(static fn (DuesRate $rate): bool => $rate->isApproved()
                    && $rate->effective_from->toDateString() <= $currentMonthDate)
                ->sortByDesc(static fn (DuesRate $rate): string => $rate->effective_from->toDateString().'-'.str_pad((string) $rate->id, 12, '0', STR_PAD_LEFT))
                ->first();

            $pendingCount = $type->rates
                ->filter(static fn (DuesRate $rate): bool => $rate->isDraft())
                ->count();

            $pendingRatesTotal += $pendingCount;

            return [
                'public_id' => $type->public_id,
                'name' => $type->name,
                'description' => $type->description,
                'is_active' => $type->is_active,
                'current_rate' => $currentRate !== null ? [
                    'public_id' => $currentRate->public_id,
                    'amount' => $currentRate->amount,
                    'effective_from' => $currentRate->effectiveMonth(),
                ] : null,
                'pending_rates_count' => $pendingCount,
                'rates' => $type->rates->map(static fn (DuesRate $rate): array => [
                    'public_id' => $rate->public_id,
                    'amount' => $rate->amount,
                    'effective_from' => $rate->effectiveMonth(),
                    'status' => $rate->status->value,
                    'proposed_by_name' => $rate->proposer->displayName(),
                    'approved_by_name' => $rate->approver?->displayName(),
                    'approved_at' => $rate->approved_at?->setTimezone($timezone)->toIso8601String(),
                    'decision_note' => $rate->decision_note,
                    'created_at' => $rate->created_at?->setTimezone($timezone)->toIso8601String(),
                    'can' => [
                        'update' => $rate->status === DuesRateStatus::Draf && $actor->can('update', $rate),
                        'delete' => $rate->status === DuesRateStatus::Draf && $actor->can('delete', $rate),
                        'approve' => $rate->status === DuesRateStatus::Draf && $actor->can('approve', $rate),
                        'reject' => $rate->status === DuesRateStatus::Draf && $actor->can('reject', $rate),
                    ],
                ])->values()->all(),
                'can' => [
                    'update' => $actor->can('update', $type),
                ],
            ];
        })->values()->all();

        return Inertia::render('Pengurus/Iuran/Jenis', [
            'dues_types' => $rows,
            'current_month' => $currentMonthString,
            'pending_rates_total' => $pendingRatesTotal,
            'can' => [
                'create_type' => $actor->can('create', DuesType::class),
                'propose_rate' => $actor->can('create', DuesRate::class),
            ],
        ]);
    }

    public function store(StoreDuesTypeRequest $request, CreateDuesType $action): RedirectResponse
    {
        Gate::authorize('create', DuesType::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, description?: string|null, is_active?: bool} $validated */
        $validated = $request->validated();

        $action->execute($validated, $actor);

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Jenis iuran berhasil ditambahkan.');
    }

    public function update(
        UpdateDuesTypeRequest $request,
        DuesType $duesType,
        UpdateDuesType $action,
    ): RedirectResponse {
        Gate::authorize('update', $duesType);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, description?: string|null, is_active?: bool} $validated */
        $validated = $request->validated();

        $action->execute($duesType, $validated, $actor);

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Jenis iuran berhasil diperbarui.');
    }
}
