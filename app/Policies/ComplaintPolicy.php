<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Pengaduan\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class ComplaintPolicy extends HouseholdOwnedPolicy
{
    public function viewAnyPengurus(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function view(User $actor, Complaint $complaint): Response
    {
        if ($actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return Response::allow();
        }

        if ($complaint->is_public) {
            return Response::allow();
        }

        return $this->allowOwnOnlyOrNotFound($actor, $complaint);
    }

    public function create(User $actor): bool
    {
        return $actor->household_id !== null;
    }

    public function updateStatus(User $actor, Complaint $complaint): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function togglePublic(User $actor, Complaint $complaint): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
