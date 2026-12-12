<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class InventoryItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, InventoryItem $item): Response
    {
        if ($item->is_active || $this->manage($actor)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function manage(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $actor): bool
    {
        return $this->manage($actor);
    }

    public function update(User $actor, InventoryItem $item): bool
    {
        return $this->manage($actor);
    }
}
