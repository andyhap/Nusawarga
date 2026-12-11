<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class ResidentPolicy extends HouseholdOwnedPolicy
{
    public function create(User $actor, Household $household): bool
    {
        return $actor->isSekretaris();
    }

    public function update(User $actor, Resident $resident): bool
    {
        return $actor->isSekretaris();
    }

    public function mutate(User $actor, Resident $resident): bool
    {
        return $actor->isSekretaris();
    }

    public function revealOwnNik(User $actor, Resident $resident): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $resident);
    }

    public function revealNikAsPengurus(User $actor, Resident $resident): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
