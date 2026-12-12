<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Models\CashEntry;
use App\Models\User;

class CashEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Bendahara, Role::Ketua]);
    }

    public function view(User $user, CashEntry $entry): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Bendahara, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $user->isBendahara();
    }
}
