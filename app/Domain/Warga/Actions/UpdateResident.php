<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateResident
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Resident $resident,
        array $data,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): Resident {
        return DB::transaction(function () use ($resident, $data, $actor, $actorLabel): Resident {
            /** @var Household $household */
            $household = Household::query()
                ->whereKey($resident->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $resident->auditSnapshot();

            $newRelationship = $data['family_relationship'] instanceof FamilyRelationship
                ? $data['family_relationship']
                : FamilyRelationship::from((string) $data['family_relationship']);

            $wasActiveHead = $resident->family_relationship === FamilyRelationship::KepalaKeluarga
                && $resident->status === ResidentStatus::Aktif;
            $willBeActiveHead = $newRelationship === FamilyRelationship::KepalaKeluarga
                && $resident->status === ResidentStatus::Aktif;

            if ($willBeActiveHead && ! $wasActiveHead) {
                $otherActiveHeadExists = Resident::query()
                    ->where('household_id', $household->getKey())
                    ->where('id', '!=', $resident->getKey())
                    ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                    ->where('status', ResidentStatus::Aktif->value)
                    ->exists();

                if ($otherActiveHeadExists) {
                    throw ValidationException::withMessages([
                        'family_relationship' => 'KK ini sudah memiliki kepala keluarga aktif.',
                    ]);
                }
            }

            if ($wasActiveHead && ! $willBeActiveHead && $household->status === HouseholdStatus::Aktif) {
                $otherActiveHeadExists = Resident::query()
                    ->where('household_id', $household->getKey())
                    ->where('id', '!=', $resident->getKey())
                    ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                    ->where('status', ResidentStatus::Aktif->value)
                    ->exists();

                if (! $otherActiveHeadExists) {
                    throw ValidationException::withMessages([
                        'family_relationship' => 'KK aktif harus memiliki tepat satu kepala keluarga aktif.',
                    ]);
                }
            }

            $updates = [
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
                'family_relationship' => $newRelationship,
                'father_name' => trim((string) $data['father_name']),
                'mother_name' => trim((string) $data['mother_name']),
            ];

            if (isset($data['nik']) && is_string($data['nik']) && trim($data['nik']) !== '') {
                $updates['nik'] = $data['nik'];
            }

            $resident->fill($updates);
            $resident->save();

            $after = $resident->auditSnapshot();

            $this->auditLogger->log(
                action: 'resident.updated',
                subject: $resident,
                before: $before,
                after: $after,
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return $resident;
        });
    }
}
