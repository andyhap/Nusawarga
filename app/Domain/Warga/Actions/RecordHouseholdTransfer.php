<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordHouseholdTransfer
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        Resident $resident,
        Household $toHousehold,
        CarbonImmutable $occurredOn,
        User $actor,
        ?FamilyRelationship $newRelationship = null,
        ?string $note = null,
    ): PopulationEvent {
        return DB::transaction(function () use ($resident, $toHousehold, $occurredOn, $actor, $newRelationship, $note): PopulationEvent {
            $lockIds = array_values(array_unique([$resident->household_id, $toHousehold->getKey()]));
            sort($lockIds);

            $locked = Household::query()
                ->whereIn('id', $lockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Household $fromHousehold */
            $fromHousehold = $locked->get($resident->household_id);
            /** @var Household $targetHousehold */
            $targetHousehold = $locked->get($toHousehold->getKey());

            $resident->refresh();

            if ($resident->status !== ResidentStatus::Aktif) {
                throw ValidationException::withMessages([
                    'type' => 'Pindah KK hanya dapat dicatat untuk anggota berstatus aktif.',
                ]);
            }

            if ($fromHousehold->getKey() === $targetHousehold->getKey()) {
                throw ValidationException::withMessages([
                    'to_household_public_id' => 'KK tujuan harus berbeda dari KK asal.',
                ]);
            }

            if ($targetHousehold->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'to_household_public_id' => 'KK tujuan harus berstatus aktif.',
                ]);
            }

            $beforeResident = $resident->auditSnapshot();

            if ($resident->family_relationship === FamilyRelationship::KepalaKeluarga && $fromHousehold->status === HouseholdStatus::Aktif) {
                $otherActiveCount = Resident::query()
                    ->where('household_id', $fromHousehold->getKey())
                    ->where('id', '!=', $resident->getKey())
                    ->where('status', ResidentStatus::Aktif->value)
                    ->count();

                if ($otherActiveCount > 0) {
                    throw ValidationException::withMessages([
                        'type' => 'KK asal masih memiliki anggota aktif lain. Alihkan kepala keluarga di KK asal terlebih dahulu.',
                    ]);
                }

                $account = $fromHousehold->account()->with('userRoles')->first();

                if ($account !== null && $account->isKetua()) {
                    throw ValidationException::withMessages([
                        'type' => 'Akun KK asal masih memegang peran Ketua RT. Serahkan peran Ketua terlebih dahulu.',
                    ]);
                }

                $fromHousehold->status = HouseholdStatus::Pindah;
                $fromHousehold->save();
            }

            $resolvedRelationship = $newRelationship ?? (
                $resident->family_relationship === FamilyRelationship::KepalaKeluarga
                    ? FamilyRelationship::FamiliLain
                    : $resident->family_relationship
            );

            if ($resolvedRelationship === FamilyRelationship::KepalaKeluarga) {
                $targetHasActiveHead = Resident::query()
                    ->where('household_id', $targetHousehold->getKey())
                    ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                    ->where('status', ResidentStatus::Aktif->value)
                    ->exists();

                if ($targetHasActiveHead) {
                    throw ValidationException::withMessages([
                        'new_family_relationship' => 'KK tujuan sudah memiliki kepala keluarga aktif.',
                    ]);
                }
            }

            $resident->household_id = $targetHousehold->getKey();
            $resident->family_relationship = $resolvedRelationship;
            $resident->status_changed_on = $occurredOn;
            $resident->save();

            $event = PopulationEvent::query()->create([
                'resident_id' => $resident->getKey(),
                'household_id' => $targetHousehold->getKey(),
                'type' => PopulationEventType::PindahKk,
                'occurred_on' => $occurredOn,
                'from_household_id' => $fromHousehold->getKey(),
                'to_household_id' => $targetHousehold->getKey(),
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'recorded_by' => $actor->getKey(),
            ]);

            $this->auditLogger->log(
                action: 'population_event.recorded',
                subject: $event,
                before: [
                    'resident' => $beforeResident,
                    'from_household_public_id' => $fromHousehold->public_id,
                ],
                after: [
                    'type' => $event->type->value,
                    'occurred_on' => $event->occurred_on->toDateString(),
                    'resident_public_id' => $resident->public_id,
                    'from_household_public_id' => $fromHousehold->public_id,
                    'to_household_public_id' => $targetHousehold->public_id,
                    'family_relationship' => $resident->family_relationship->value,
                    'note' => $event->note,
                ],
                actor: $actor,
            );

            return $event;
        });
    }
}
