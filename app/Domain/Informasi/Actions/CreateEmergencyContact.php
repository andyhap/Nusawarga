<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\EmergencyContact;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateEmergencyContact
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   category: string,
     *   name: string,
     *   phone: string,
     *   address?: string|null,
     *   sort_order?: int|null
     * }  $data
     */
    public function execute(array $data, User $actor): EmergencyContact
    {
        return DB::transaction(function () use ($data, $actor): EmergencyContact {
            $address = isset($data['address']) && trim($data['address']) !== ''
                ? trim($data['address'])
                : null;

            $contact = EmergencyContact::query()->create([
                'category' => $data['category'],
                'name' => trim($data['name']),
                'phone' => trim($data['phone']),
                'address' => $address,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->auditLogger->log(
                action: 'emergency_contact.created',
                subject: $contact,
                before: null,
                after: $contact->auditSnapshot(),
                actor: $actor,
            );

            return $contact;
        });
    }
}
