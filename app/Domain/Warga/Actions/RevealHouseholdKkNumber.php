<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Models\Household;
use App\Models\User;

final class RevealHouseholdKkNumber
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(Household $household, User $actor): string
    {
        $this->auditLogger->log(
            action: 'household.kk_number_revealed',
            subject: $household,
            after: [
                'public_id' => $household->public_id,
                'kk_number_last4' => $household->kk_number_last4,
            ],
            actor: $actor,
        );

        return $household->kk_number;
    }
}
