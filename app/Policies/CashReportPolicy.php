<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Models\CashReport;
use App\Models\User;

class CashReportPolicy
{
    public function viewAnyPengurus(User $user): bool
    {
        return $user->hasAnyRole([Role::Bendahara, Role::Ketua]);
    }

    public function submit(User $user): bool
    {
        return $user->isBendahara();
    }

    public function approve(User $user, CashReport $report): bool
    {
        return $user->isKetua();
    }

    public function reject(User $user, CashReport $report): bool
    {
        return $user->isKetua();
    }
}
