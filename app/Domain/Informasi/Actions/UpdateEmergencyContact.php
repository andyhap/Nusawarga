<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\EmergencyContact;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateEmergencyContact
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
    public function execute(EmergencyContact $contact, array $data, User $actor): EmergencyContact
    {
        return DB::transaction(function () use ($contact, $data, $actor): EmergencyContact {
            $before = $contact->auditSnapshot();

            $address = isset($data['address']) && trim($data['address']) !== ''
                ? trim($data['address'])
                : null;

            $contact->fill([
                'category' => $data['category'],
                'name' => trim($data['name']),
                'phone' => trim($data['phone']),
                'address' => $address,
                'sort_order' => (int) ($data['sort_order'] ?? $contact->sort_order),
            ]);
            $contact->save();

            $this->auditLogger->log(
                action: 'emergency_contact.updated',
                subject: $contact,
                before: $before,
                after: $contact->auditSnapshot(),
                actor: $actor,
            );

            return $contact;
        });
    }
}
