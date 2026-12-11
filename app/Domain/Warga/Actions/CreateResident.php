<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateResident
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Household $household,
        array $data,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): Resident {
        return DB::transaction(function () use ($household, $data, $actor, $actorLabel): Resident {
            Household::query()->whereKey($household->getKey())->lockForUpdate()->first();

            $relationship = $data['family_relationship'] instanceof FamilyRelationship
                ? $data['family_relationship']
                : FamilyRelationship::from((string) $data['family_relationship']);

            if ($relationship === FamilyRelationship::KepalaKeluarga) {
                $hasActiveHead = Resident::query()
                    ->where('household_id', $household->getKey())
                    ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                    ->where('status', ResidentStatus::Aktif->value)
                    ->exists();

                if ($hasActiveHead) {
                    throw ValidationException::withMessages([
                        'family_relationship' => 'KK ini sudah memiliki kepala keluarga aktif.',
                    ]);
                }
            }

            $resident = Resident::query()->create([
                'household_id' => $household->getKey(),
                'nik' => (string) $data['nik'],
                'full_name' => trim((string) $data['full_name']),
                'birth_place' => trim((string) $data['birth_place']),
                'birth_date' => CarbonImmutable::parse((string) $data['birth_date']),
                'gender' => $data['gender'],
                'religion' => $data['religion'],
                'marital_status' => $data['marital_status'],
                'education' => trim((string) $data['education']),
                'occupation' => trim((string) $data['occupation']),
                'citizenship' => $data['citizenship'],
                'blood_type' => $data['blood_type'],
                'family_relationship' => $relationship,
                'father_name' => trim((string) $data['father_name']),
                'mother_name' => trim((string) $data['mother_name']),
                'status' => ResidentStatus::Aktif,
                'status_changed_on' => null,
            ]);

            $this->auditLogger->log(
                action: 'resident.created',
                subject: $resident,
                after: $resident->auditSnapshot(),
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return $resident;
        });
    }
}
