<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\EmergencyContact;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEmergencyContact
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(EmergencyContact $contact, User $actor): void
    {
        DB::transaction(function () use ($contact, $actor): void {
            $before = $contact->auditSnapshot();

            $this->auditLogger->log(
                action: 'emergency_contact.deleted',
                subject: $contact,
                before: $before,
                after: null,
                actor: $actor,
            );

            $contact->delete();
        });
    }
}
