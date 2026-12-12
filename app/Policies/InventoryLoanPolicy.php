<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class InventoryLoanPolicy extends HouseholdOwnedPolicy
{
    public function viewAnyPengurus(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $actor): bool
    {
        return $actor->household_id !== null;
    }

    public function cancel(User $actor, InventoryLoan $loan): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $loan);
    }

    public function decide(User $actor, InventoryLoan $loan): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
