<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return false;
        }

        if ($target->isKetua() && ! $actor->isKetua()) {
            return false;
        }

        return true;
    }

    public function resetPassword(User $actor, User $target): bool
    {
        if ($actor->isKetua()) {
            return true;
        }

        if ($actor->isSekretaris()) {
            return ! $target->isKetua();
        }

        return false;
    }

    public function deactivate(User $actor, User $target): bool
    {
        if (! $this->update($actor, $target)) {
            return false;
        }

        return ! $target->isKetua();
    }

    public function manageRoles(User $actor, User $target): bool
    {
        return $actor->isKetua() && ! $target->isKetua();
    }

    public function handOverKetua(User $actor): bool
    {
        return $actor->isKetua();
    }
}
