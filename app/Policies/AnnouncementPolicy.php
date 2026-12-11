<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Informasi\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return $announcement->isActive();
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->manage($user);
    }
}
