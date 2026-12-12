<?php

namespace App\Http\Controllers\Inventaris;

use App\Domain\Inventaris\Actions\CancelInventoryLoan;
use App\Domain\Inventaris\Actions\RequestInventoryLoan;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventaris\StoreInventoryLoanRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InventoryLoanController extends Controller
{
    public function store(StoreInventoryLoanRequest $request, RequestInventoryLoan $action): RedirectResponse
    {
        Gate::authorize('create', InventoryLoan::class);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        /** @var InventoryItem $item */
        $item = InventoryItem::query()
            ->where('public_id', (string) $validated['item_public_id'])
            ->firstOrFail();

        $action->execute(
            item: $item,
            quantity: (int) $validated['quantity'],
            startDate: CarbonImmutable::createFromFormat('!Y-m-d', (string) $validated['start_date']),
            endDate: CarbonImmutable::createFromFormat('!Y-m-d', (string) $validated['end_date']),
            purpose: (string) $validated['purpose'],
            actor: $actor,
        );

        return redirect()
            ->route('inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan pengurus.');
    }

    public function cancel(
        Request $request,
        InventoryLoan $inventoryLoan,
        CancelInventoryLoan $action,
    ): RedirectResponse {
        Gate::authorize('cancel', $inventoryLoan);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute(
            loan: $inventoryLoan,
            actor: $actor,
            byPengurus: false,
        );

        return redirect()
            ->route('inventaris.index', ['tab' => 'peminjaman'])
            ->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }
}
