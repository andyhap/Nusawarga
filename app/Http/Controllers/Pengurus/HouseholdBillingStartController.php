<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\UpdateHouseholdBillingStartMonth;
use App\Domain\Warga\Models\Household;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\UpdateBillingStartMonthRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class HouseholdBillingStartController extends Controller
{
    public function update(
        UpdateBillingStartMonthRequest $request,
        Household $household,
        UpdateHouseholdBillingStartMonth $action,
    ): RedirectResponse {
        Gate::authorize('updateBillingStart', $household);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{billing_start_month: string} $validated */
        $validated = $request->validated();

        $action->execute($household, $validated['billing_start_month'], $actor);

        return back()->with('success', 'Bulan mulai tagihan KK berhasil diperbarui.');
    }
}
