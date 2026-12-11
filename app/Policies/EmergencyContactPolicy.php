<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Informasi\Models\EmergencyContact;
use App\Models\User;

class EmergencyContactPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, EmergencyContact $contact): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, EmergencyContact $contact): bool
    {
        return $this->manage($user);
    }
}
