<?php

namespace App\Domain\Shared\Authorization;

interface HouseholdOwned
{
    public function ownerHouseholdId(): ?int;
}
