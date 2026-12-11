<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;

final readonly class TransferredHouseholdAccount
{
    /**
     * @param  list<string>  $revokedRoles
     */
    public function __construct(
        public Household $household,
        public Resident $oldHead,
        public Resident $newHead,
        public User $account,
        public string $temporaryPassword,
        public array $revokedRoles,
    ) {}
}
