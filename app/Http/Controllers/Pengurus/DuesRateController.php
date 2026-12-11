<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\ApproveDuesRate;
use App\Domain\Keuangan\Actions\DeleteDuesRate;
use App\Domain\Keuangan\Actions\ProposeDuesRate;
use App\Domain\Keuangan\Actions\RejectDuesRate;
use App\Domain\Keuangan\Actions\UpdateDuesRate;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\ApproveDuesRateRequest;
use App\Http\Requests\Pengurus\RejectDuesRateRequest;
use App\Http\Requests\Pengurus\StoreDuesRateRequest;
use App\Http\Requests\Pengurus\UpdateDuesRateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DuesRateController extends Controller
{
    public function store(StoreDuesRateRequest $request, ProposeDuesRate $action): RedirectResponse
    {
        Gate::authorize('create', DuesRate::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{dues_type_public_id: string, amount: int, effective_from: string} $validated */
        $validated = $request->validated();

        /** @var DuesType $duesType */
        $duesType = DuesType::query()
            ->where('public_id', $validated['dues_type_public_id'])
            ->firstOrFail();

        $action->execute([
            'dues_type_id' => $duesType->id,
            'amount' => (int) $validated['amount'],
            'effective_from' => $validated['effective_from'],
        ], $actor);

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Draf tarif berhasil diajukan untuk persetujuan Ketua RT.');
    }

    public function update(
        UpdateDuesRateRequest $request,
        DuesRate $duesRate,
        UpdateDuesRate $action,
    ): RedirectResponse {
        Gate::authorize('update', $duesRate);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{amount: int, effective_from: string} $validated */
        $validated = $request->validated();

        $action->execute($duesRate, [
            'amount' => (int) $validated['amount'],
            'effective_from' => $validated['effective_from'],
        ], $actor);

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Draf tarif berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        DuesRate $duesRate,
        DeleteDuesRate $action,
    ): RedirectResponse {
        Gate::authorize('delete', $duesRate);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($duesRate, $actor);

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Draf tarif berhasil dihapus.');
    }

    public function approve(
        ApproveDuesRateRequest $request,
        DuesRate $duesRate,
        ApproveDuesRate $action,
    ): RedirectResponse {
        Gate::authorize('approve', $duesRate);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{decision_note?: string|null} $validated */
        $validated = $request->validated();

        $action->execute(
            rate: $duesRate,
            actor: $actor,
            decisionNote: $validated['decision_note'] ?? null,
        );

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Tarif iuran berhasil disetujui.');
    }

    public function reject(
        RejectDuesRateRequest $request,
        DuesRate $duesRate,
        RejectDuesRate $action,
    ): RedirectResponse {
        Gate::authorize('reject', $duesRate);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{decision_note: string} $validated */
        $validated = $request->validated();

        $action->execute(
            rate: $duesRate,
            decisionNote: $validated['decision_note'],
            actor: $actor,
        );

        return to_route('pengurus.iuran.jenis.index')
            ->with('success', 'Usulan tarif iuran ditolak.');
    }
}
