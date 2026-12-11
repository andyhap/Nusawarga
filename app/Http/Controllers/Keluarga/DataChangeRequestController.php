<?php

namespace App\Http\Controllers\Keluarga;

use App\Domain\Warga\Actions\SubmitDataChangeRequest;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Http\Controllers\Controller;
use App\Http\Requests\Keluarga\StoreDataChangeRequestRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DataChangeRequestController extends Controller
{
    public function store(
        StoreDataChangeRequestRequest $request,
        SubmitDataChangeRequest $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('create', DataChangeRequest::class);

        if ($actor->household_id === null) {
            abort(404);
        }

        $household = Household::query()->findOrFail($actor->household_id);

        /** @var array{resident_public_id?: string|null, changes: array<string, mixed>, note?: string|null} $validated */
        $validated = $request->validated();

        $resident = null;
        $residentPublicId = $validated['resident_public_id'] ?? null;

        if (is_string($residentPublicId) && $residentPublicId !== '') {
            $resident = Resident::query()
                ->where('household_id', $household->id)
                ->where('public_id', $residentPublicId)
                ->first();

            if ($resident === null) {
                abort(404);
            }
        }

        $action->handle(
            household: $household,
            resident: $resident,
            changes: $validated['changes'],
            note: isset($validated['note']) ? (string) $validated['note'] : null,
            actor: $actor,
        );

        return redirect()
            ->route('keluarga.show')
            ->with('success', 'Pengajuan perubahan data berhasil dikirim dan menunggu persetujuan Sekretaris.');
    }
}
