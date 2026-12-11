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

final class RecordResidentDeath
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        Resident $resident,
        CarbonImmutable $occurredOn,
        User $actor,
        ?string $note = null,
    ): PopulationEvent {
        return DB::transaction(function () use ($resident, $occurredOn, $actor, $note): PopulationEvent {
            /** @var Household $household */
            $household = Household::query()
                ->whereKey($resident->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $resident->refresh();

            if ($resident->status !== ResidentStatus::Aktif) {
                throw ValidationException::withMessages([
                    'type' => 'Mutasi kematian hanya dapat dicatat untuk anggota berstatus aktif.',
                ]);
            }

            $beforeResident = $resident->auditSnapshot();

            if ($resident->family_relationship === FamilyRelationship::KepalaKeluarga && $household->status === HouseholdStatus::Aktif) {
                $otherActiveCount = Resident::query()
                    ->where('household_id', $household->getKey())
                    ->where('id', '!=', $resident->getKey())
                    ->where('status', ResidentStatus::Aktif->value)
                    ->count();

                if ($otherActiveCount > 0) {
                    throw ValidationException::withMessages([
                        'type' => 'KK aktif masih memiliki anggota lain. Gunakan fitur Pengalihan Akun KK untuk menetapkan kepala keluarga baru.',
                    ]);
                }

                $account = $household->account()->with('userRoles')->first();

                if ($account !== null && $account->isKetua()) {
                    throw ValidationException::withMessages([
                        'type' => 'Akun KK ini masih memegang peran Ketua RT. Serahkan peran Ketua terlebih dahulu sebelum menonaktifkan kepala keluarga.',
                    ]);
                }

                $household->status = HouseholdStatus::Nonaktif;
                $household->save();
            }

            $resident->status = ResidentStatus::Meninggal;
            $resident->status_changed_on = $occurredOn;
            $resident->save();

            $event = PopulationEvent::query()->create([
                'resident_id' => $resident->getKey(),
                'household_id' => $household->getKey(),
                'type' => PopulationEventType::Meninggal,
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
                    'resident' => $beforeResident,
                ],
                after: [
                    'type' => $event->type->value,
                    'occurred_on' => $event->occurred_on->toDateString(),
                    'household_public_id' => $household->public_id,
                    'resident_public_id' => $resident->public_id,
                    'resident_status' => $resident->status->value,
                    'household_status' => $household->status->value,
                    'note' => $event->note,
                ],
                actor: $actor,
            );

            return $event;
        });
    }
}
