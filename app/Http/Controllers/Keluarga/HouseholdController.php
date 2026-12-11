<?php

namespace App\Http\Controllers\Keluarga;

use App\Domain\Warga\Actions\RevealHouseholdKkNumber;
use App\Domain\Warga\Actions\RevealResidentNik;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\HouseholdPresenter;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HouseholdController extends Controller
{
    public function __construct(
        private readonly HouseholdPresenter $presenter,
    ) {}

    public function show(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->household_id === null) {
            return Inertia::render('Keluarga/Show', [
                'household' => null,
                'residents' => [],
                'can' => [
                    'reveal_kk' => false,
                ],
            ]);
        }

        $household = Household::query()
            ->with([
                'account:id,public_id,household_id,username,is_active',
                'account.userRoles',
                'residents' => static function ($query): void {
                    $query
                        ->orderByRaw("CASE WHEN family_relationship = 'kepala_keluarga' AND status = 'aktif' THEN 0 ELSE 1 END")
                        ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                        ->orderBy('full_name');
                },
            ])
            ->findOrFail($actor->household_id);

        Gate::authorize('view', $household);

        $residents = $household->residents
            ->map(fn (Resident $resident): array => $this->presenter->presentResident($resident, $actor, forPengurus: false))
            ->values()
            ->all();

        return Inertia::render('Keluarga/Show', [
            'household' => $this->presenter->presentDetail($household),
            'residents' => $residents,
            'can' => [
                'reveal_kk' => $actor->can('revealKkNumber', $household),
            ],
        ]);
    }

    public function revealKkNumber(Request $request, RevealHouseholdKkNumber $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->household_id === null) {
            abort(404);
        }

        $household = Household::query()->findOrFail($actor->household_id);

        Gate::authorize('revealKkNumber', $household);

        $kkNumber = $action->handle($household, $actor);

        return response()
            ->json([
                'value' => $kkNumber,
                'expires_in_seconds' => 30,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function revealNik(Request $request, Resident $resident, RevealResidentNik $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('revealOwnNik', $resident);

        $nik = $action->handle($resident, $actor);

        return response()
            ->json([
                'value' => $nik,
                'expires_in_seconds' => 30,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
