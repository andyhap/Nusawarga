<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Models\DuesType;
use App\Models\User;

class DuesTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Role::Bendahara, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    public function update(User $user, DuesType $duesType): bool
    {
        return $user->isBendahara();
    }
}
