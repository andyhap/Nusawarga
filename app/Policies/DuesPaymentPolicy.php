<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Models\User;

class DuesPaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Role::Bendahara, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    public function void(User $user, DuesPayment $payment): bool
    {
        return $user->isBendahara();
    }
}
