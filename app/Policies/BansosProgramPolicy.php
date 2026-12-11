<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Bansos\Models\BansosProgram;
use App\Models\User;

class BansosProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, BansosProgram $program): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, BansosProgram $program): bool
    {
        return $this->canManage($user);
    }

    public function manageEligibility(User $user): bool
    {
        return $this->canManage($user);
    }

    public function downloadReport(User $user): bool
    {
        return $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
