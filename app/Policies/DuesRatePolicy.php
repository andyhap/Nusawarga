<?php

namespace App\Policies;

use App\Domain\Keuangan\Models\DuesRate;
use App\Models\User;

class DuesRatePolicy
{
    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    public function update(User $user, DuesRate $rate): bool
    {
        return $user->isBendahara();
    }

    public function delete(User $user, DuesRate $rate): bool
    {
        return $user->isBendahara();
    }

    public function approve(User $user, DuesRate $rate): bool
    {
        return $user->isKetua();
    }

    public function reject(User $user, DuesRate $rate): bool
    {
        return $user->isKetua();
    }
}
