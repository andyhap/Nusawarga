<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Informasi\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        return true;
    }

    public function rsvp(User $user, Event $event): bool
    {
        return $user->household_id !== null;
    }

    public function viewRecap(User $user, Event $event): bool
    {
        return $this->manage($user);
    }

    public function manageDocumentation(User $user, Event $event): bool
    {
        return $this->manage($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Event $event): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->manage($user);
    }
}
