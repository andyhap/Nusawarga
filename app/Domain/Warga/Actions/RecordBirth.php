<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordBirth
{
    public function __construct(
        private readonly CreateResident $createResident,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $residentData
     */
    public function handle(
        Household $household,
        array $residentData,
        CarbonImmutable $occurredOn,
        User $actor,
        ?string $note = null,
    ): PopulationEvent {
        return DB::transaction(function () use ($household, $residentData, $occurredOn, $actor, $note): PopulationEvent {
            /** @var Household $lockedHousehold */
            $lockedHousehold = Household::query()->whereKey($household->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedHousehold->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'type' => 'Mutasi kelahiran hanya dapat dicatat pada KK berstatus aktif.',
                ]);
            }

            $residentPayload = [
                ...$residentData,
                'birth_date' => $residentData['birth_date'] ?? $occurredOn->toDateString(),
                'family_relationship' => $residentData['family_relationship'] ?? FamilyRelationship::Anak->value,
            ];

            $resident = $this->createResident->handle($lockedHousehold, $residentPayload, $actor);

            $event = PopulationEvent::query()->create([
                'resident_id' => $resident->getKey(),
                'household_id' => $lockedHousehold->getKey(),
                'type' => PopulationEventType::Lahir,
                'occurred_on' => $occurredOn,
                'from_household_id' => null,
                'to_household_id' => null,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'recorded_by' => $actor->getKey(),
            ]);

            $this->auditLogger->log(
                action: 'population_event.recorded',
                subject: $event,
                after: [
                    'type' => $event->type->value,
                    'occurred_on' => $event->occurred_on->toDateString(),
                    'household_public_id' => $lockedHousehold->public_id,
                    'resident_public_id' => $resident->public_id,
                    'note' => $event->note,
                ],
                actor: $actor,
            );

            return $event;
        });
    }
}
