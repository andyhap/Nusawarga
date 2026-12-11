<?php

namespace App\Policies;

use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Policy dasar untuk resource milik KK.
 *
 * Mengembalikan `Response::denyAsNotFound()` (HTTP 404) bila warga mengakses
 * resource milik KK lain agar keberadaan data KK lain tidak bocor.
 */
abstract class HouseholdOwnedPolicy
{
    protected function isSameHousehold(User $actor, HouseholdOwned $resource): bool
    {
        return $actor->belongsToHousehold($resource->ownerHouseholdId());
    }

    protected function allowOwnOrNotFound(
        User $actor,
        HouseholdOwned $resource,
        bool $allowBypass = false,
    ): Response {
        if ($allowBypass || $this->isSameHousehold($actor, $resource)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    protected function allowOwnOnlyOrNotFound(User $actor, HouseholdOwned $resource): Response
    {
        return $this->allowOwnOrNotFound($actor, $resource, false);
    }
}
