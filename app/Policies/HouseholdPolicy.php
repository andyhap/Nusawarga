<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class HouseholdPolicy extends HouseholdOwnedPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua, Role::Bendahara]);
    }

    public function viewCompactOnly(User $actor): bool
    {
        return $actor->isBendahara() && ! $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function searchByIdentity(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function view(User $actor, Household $household): Response
    {
        if ($actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return Response::allow();
        }

        return $this->allowOwnOnlyOrNotFound($actor, $household);
    }

    public function viewDetail(User $actor, Household $household): Response
    {
        if ($actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return Response::allow();
        }

        if ($actor->isBendahara()) {
            return Response::deny();
        }

        return Response::denyAsNotFound();
    }

    public function create(User $actor): bool
    {
        return $actor->isSekretaris();
    }

    public function update(User $actor, Household $household): bool
    {
        return $actor->isSekretaris();
    }

    public function mutate(User $actor, Household $household): bool
    {
        return $actor->isSekretaris();
    }

    public function transferAccount(User $actor, Household $household): bool
    {
        return $actor->isSekretaris();
    }

    public function updateBillingStart(User $actor, Household $household): bool
    {
        return $actor->isBendahara();
    }

    public function revealKkNumber(User $actor, Household $household): Response
    {
        if ($actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return Response::allow();
        }

        return $this->allowOwnOnlyOrNotFound($actor, $household);
    }

    public function revealKkNumberAsPengurus(User $actor, Household $household): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
