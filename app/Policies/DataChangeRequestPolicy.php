<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class DataChangeRequestPolicy extends HouseholdOwnedPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSekretaris();
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole(Role::Warga) && $actor->household_id !== null;
    }

    public function decide(User $actor, DataChangeRequest $changeRequest): Response
    {
        if (! $actor->isSekretaris()) {
            return Response::deny();
        }

        if ($actor->household_id !== null && $changeRequest->household_id === $actor->household_id) {
            return Response::deny('Pengurus tidak dapat memutuskan pengajuan perubahan data KK sendiri.');
        }

        return Response::allow();
    }
}
