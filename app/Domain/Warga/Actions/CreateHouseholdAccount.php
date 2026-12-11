<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Akun\Actions\CreateAccount;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\WhatsAppNumberNormalizer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CreateHouseholdAccount
{
    public function __construct(
        private readonly CreateAccount $createAccount,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $householdData
     * @param  array<string, mixed>  $headData
     */
    public function handle(
        array $householdData,
        array $headData,
        string $username,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): CreatedHouseholdAccount {
        return DB::transaction(function () use ($householdData, $headData, $username, $actor, $actorLabel): CreatedHouseholdAccount {
            $registeredOn = CarbonImmutable::parse((string) $householdData['registered_on']);
            $billingStartMonth = isset($householdData['billing_start_month']) && $householdData['billing_start_month'] !== ''
                ? CarbonImmutable::parse((string) $householdData['billing_start_month'])->startOfMonth()
                : $registeredOn->startOfMonth();

            $household = Household::query()->create([
                'kk_number' => (string) $householdData['kk_number'],
                'address' => trim((string) $householdData['address']),
                'rt' => trim((string) ($householdData['rt'] ?? '066')),
                'rw' => trim((string) ($householdData['rw'] ?? '001')),
                'village' => trim((string) $householdData['village']),
                'district' => trim((string) $householdData['district']),
                'regency' => trim((string) $householdData['regency']),
                'province' => trim((string) $householdData['province']),
                'postal_code' => isset($householdData['postal_code']) && trim((string) $householdData['postal_code']) !== ''
                    ? trim((string) $householdData['postal_code'])
                    : null,
                'residency_status' => $householdData['residency_status'],
                'whatsapp_number' => WhatsAppNumberNormalizer::normalize(
                    isset($householdData['whatsapp_number']) ? (string) $householdData['whatsapp_number'] : null,
                ),
                'registered_on' => $registeredOn,
                'billing_start_month' => $billingStartMonth,
                'status' => HouseholdStatus::Aktif,
            ]);

            $head = Resident::query()->create([
                'household_id' => $household->getKey(),
                'nik' => (string) $headData['nik'],
                'full_name' => trim((string) $headData['full_name']),
                'birth_place' => trim((string) $headData['birth_place']),
                'birth_date' => CarbonImmutable::parse((string) $headData['birth_date']),
                'gender' => $headData['gender'],
                'religion' => $headData['religion'],
                'marital_status' => $headData['marital_status'],
                'education' => trim((string) $headData['education']),
                'occupation' => trim((string) $headData['occupation']),
                'citizenship' => $headData['citizenship'],
                'blood_type' => $headData['blood_type'],
                'family_relationship' => FamilyRelationship::KepalaKeluarga,
                'father_name' => trim((string) $headData['father_name']),
                'mother_name' => trim((string) $headData['mother_name']),
                'status' => ResidentStatus::Aktif,
                'status_changed_on' => null,
            ]);

            $createdAccount = $this->createAccount->handle(
                username: $username,
                householdId: $household->getKey(),
                actor: $actor,
                actorLabel: $actorLabel,
            );

            $this->auditLogger->log(
                action: 'household.created',
                subject: $household,
                after: $household->auditSnapshot(),
                actor: $actor,
                actorLabel: $actorLabel,
            );

            $this->auditLogger->log(
                action: 'resident.created',
                subject: $head,
                after: $head->auditSnapshot(),
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return new CreatedHouseholdAccount($household, $head, $createdAccount);
        });
    }
}
