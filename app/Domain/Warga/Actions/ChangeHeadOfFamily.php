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

final class ChangeHeadOfFamily
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        Resident $newHead,
        CarbonImmutable $occurredOn,
        User $actor,
        FamilyRelationship $previousHeadRelationship = FamilyRelationship::FamiliLain,
        ?string $note = null,
    ): PopulationEvent {
        return DB::transaction(function () use ($newHead, $occurredOn, $actor, $previousHeadRelationship, $note): PopulationEvent {
            /** @var Household $household */
            $household = Household::query()
                ->whereKey($newHead->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $newHead->refresh();

            if ($household->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'type' => 'Ganti kepala keluarga hanya dapat dilakukan pada KK berstatus aktif.',
                ]);
            }

            if ($newHead->status !== ResidentStatus::Aktif) {
                throw ValidationException::withMessages([
                    'type' => 'Kepala keluarga baru harus berstatus aktif.',
                ]);
            }

            if ($newHead->family_relationship === FamilyRelationship::KepalaKeluarga) {
                throw ValidationException::withMessages([
                    'type' => 'Anggota ini sudah berstatus kepala keluarga.',
                ]);
            }

            if ($previousHeadRelationship === FamilyRelationship::KepalaKeluarga) {
                throw ValidationException::withMessages([
                    'previous_head_relationship' => 'Hubungan baru kepala keluarga lama tidak boleh kepala_keluarga.',
                ]);
            }

            $oldHead = Resident::query()
                ->where('household_id', $household->getKey())
                ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                ->where('status', ResidentStatus::Aktif->value)
                ->first();

            $beforeOldHead = $oldHead?->auditSnapshot();
            $beforeNewHead = $newHead->auditSnapshot();

            if ($oldHead !== null) {
                $oldHead->family_relationship = $previousHeadRelationship;
                $oldHead->save();
            }

            $newHead->family_relationship = FamilyRelationship::KepalaKeluarga;
            $newHead->save();

            $event = PopulationEvent::query()->create([
                'resident_id' => $newHead->getKey(),
                'household_id' => $household->getKey(),
                'type' => PopulationEventType::GantiKepala,
                'occurred_on' => $occurredOn,
                'from_household_id' => null,
                'to_household_id' => null,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'recorded_by' => $actor->getKey(),
            ]);

            $this->auditLogger->log(
                action: 'population_event.recorded',
                subject: $event,
                before: [
                    'old_head' => $beforeOldHead,
                    'new_head' => $beforeNewHead,
                ],
                after: [
                    'type' => $event->type->value,
                    'occurred_on' => $event->occurred_on->toDateString(),
                    'household_public_id' => $household->public_id,
                    'old_head_public_id' => $oldHead?->public_id,
                    'new_head_public_id' => $newHead->public_id,
                    'note' => $event->note,
                ],
                actor: $actor,
            );

            return $event;
        });
    }
}
