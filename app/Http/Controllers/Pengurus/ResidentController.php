<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Warga\Actions\CreateResident;
use App\Domain\Warga\Actions\RevealResidentNik;
use App\Domain\Warga\Actions\UpdateResident;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreResidentRequest;
use App\Http\Requests\Pengurus\UpdateResidentRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ResidentController extends Controller
{
    public function store(StoreResidentRequest $request, Household $household, CreateResident $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $resident = $action->handle($household, $request->validated(), $actor);

        return to_route('pengurus.kk.show', ['household' => $household])
            ->with('success', "Anggota keluarga {$resident->full_name} berhasil ditambahkan.");
    }

    public function update(UpdateResidentRequest $request, Resident $resident, UpdateResident $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->handle($resident, $request->validated(), $actor);
        $resident->loadMissing('household:id,public_id');

        return to_route('pengurus.kk.show', ['household' => $resident->household])
            ->with('success', "Data anggota keluarga {$resident->full_name} berhasil diperbarui.");
    }

    public function revealNik(Request $request, Resident $resident, RevealResidentNik $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('revealNikAsPengurus', $resident);

        $nik = $action->handle($resident, $actor);

        return response()
            ->json([
                'value' => $nik,
                'expires_in_seconds' => 30,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
