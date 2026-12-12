<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Inventaris\Actions\ApproveInventoryLoan;
use App\Domain\Inventaris\Actions\CancelInventoryLoan;
use App\Domain\Inventaris\Actions\MarkInventoryLoanBorrowed;
use App\Domain\Inventaris\Actions\MarkInventoryLoanReturned;
use App\Domain\Inventaris\Actions\RejectInventoryLoan;
use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\ApproveInventoryLoanRequest;
use App\Http\Requests\Pengurus\CancelInventoryLoanRequest;
use App\Http\Requests\Pengurus\RejectInventoryLoanRequest;
use App\Http\Requests\Pengurus\ReturnInventoryLoanRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InventoryLoanController extends Controller
{
    public function approve(
        ApproveInventoryLoanRequest $request,
        InventoryLoan $inventoryLoan,
        ApproveInventoryLoan $action,
    ): RedirectResponse {
        Gate::authorize('decide', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            loan: $inventoryLoan,
            actor: $actor,
            note: isset($validated['decision_note']) ? (string) $validated['decision_note'] : null,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Pengajuan peminjaman berhasil disetujui.');
    }

    public function reject(
        RejectInventoryLoanRequest $request,
        InventoryLoan $inventoryLoan,
        RejectInventoryLoan $action,
    ): RedirectResponse {
        Gate::authorize('decide', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            loan: $inventoryLoan,
            reason: (string) $validated['decision_note'],
            actor: $actor,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Pengajuan peminjaman ditolak.');
    }

    public function cancel(
        CancelInventoryLoanRequest $request,
        InventoryLoan $inventoryLoan,
        CancelInventoryLoan $action,
    ): RedirectResponse {
        Gate::authorize('decide', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            loan: $inventoryLoan,
            actor: $actor,
            byPengurus: true,
            note: isset($validated['decision_note']) ? (string) $validated['decision_note'] : null,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Peminjaman berhasil dibatalkan.');
    }

    public function markBorrowed(
        Request $request,
        InventoryLoan $inventoryLoan,
        MarkInventoryLoanBorrowed $action,
    ): RedirectResponse {
        Gate::authorize('decide', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute(
            loan: $inventoryLoan,
            actor: $actor,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Peminjaman ditandai sedang dipinjam.');
    }

    public function markReturned(
        ReturnInventoryLoanRequest $request,
        InventoryLoan $inventoryLoan,
        MarkInventoryLoanReturned $action,
    ): RedirectResponse {
        Gate::authorize('decide', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $action->execute(
            loan: $inventoryLoan,
            returnCondition: InventoryCondition::from((string) $validated['return_condition']),
            returnNote: isset($validated['return_note']) ? (string) $validated['return_note'] : null,
            updateItemCondition: (bool) ($validated['update_item_condition'] ?? false),
            actor: $actor,
        );

        return redirect()
            ->route('pengurus.inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Pengembalian barang berhasil dicatat.');
    }
}
