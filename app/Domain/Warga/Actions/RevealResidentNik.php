<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Models\Resident;
use App\Models\User;

final class RevealResidentNik
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(Resident $resident, User $actor): string
    {
        $resident->loadMissing('household:id,public_id');

        $this->auditLogger->log(
            action: 'resident.nik_revealed',
            subject: $resident,
            after: [
                'public_id' => $resident->public_id,
                'household_public_id' => $resident->household->public_id,
                'nik_last4' => $resident->nik_last4,
            ],
            actor: $actor,
        );

        return $resident->nik;
    }
}
