<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Akun\Actions\CreatedAccount;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;

final readonly class CreatedHouseholdAccount
{
    public function __construct(
        public Household $household,
        public Resident $headOfFamily,
        public CreatedAccount $createdAccount,
    ) {}
}
