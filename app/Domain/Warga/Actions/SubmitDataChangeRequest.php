<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\DataChangeFieldAllowlist;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SubmitDataChangeRequest
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function handle(
        Household $household,
        ?Resident $resident,
        array $changes,
        ?string $note,
        User $actor,
    ): DataChangeRequest {
        return DB::transaction(function () use ($household, $resident, $changes, $note, $actor): DataChangeRequest {
            /** @var Household $lockedHousehold */
            $lockedHousehold = Household::query()
                ->whereKey($household->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedHousehold->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'changes' => 'Pengajuan perubahan data hanya dapat dibuat untuk KK berstatus aktif.',
                ]);
            }

            $lockedResident = null;

            if ($resident !== null) {
                /** @var Resident $lockedResident */
                $lockedResident = Resident::query()
                    ->whereKey($resident->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedResident->household_id !== $lockedHousehold->id) {
                    abort(404);
                }

                if ($lockedResident->status !== ResidentStatus::Aktif) {
                    throw ValidationException::withMessages([
                        'resident_public_id' => 'Pengajuan perubahan data hanya dapat dibuat untuk anggota berstatus aktif.',
                    ]);
                }
            }

            $normalizedChanges = DataChangeFieldAllowlist::validateAndNormalize(
                changes: $changes,
                household: $lockedHousehold,
                resident: $lockedResident,
            );

            $hasPending = DataChangeRequest::query()
                ->where('household_id', $lockedHousehold->id)
                ->where('status', DataChangeRequestStatus::Menunggu->value)
                ->when(
                    $lockedResident !== null,
                    static fn ($query) => $query->where('resident_id', $lockedResident->id),
                    static fn ($query) => $query->whereNull('resident_id'),
                )
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'changes' => $lockedResident !== null
                        ? 'Masih ada pengajuan perubahan yang menunggu keputusan untuk anggota ini.'
                        : 'Masih ada pengajuan perubahan data KK yang menunggu keputusan.',
                ]);
            }

            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            $changeRequest = DataChangeRequest::query()->create([
                'household_id' => $lockedHousehold->id,
                'resident_id' => $lockedResident?->id,
                'requested_by' => $actor->id,
                'changes' => $normalizedChanges,
                'note' => $trimmedNote,
                'status' => DataChangeRequestStatus::Menunggu,
            ]);

            $this->auditLogger->log(
                action: 'data_change_request.submitted',
                subject: $changeRequest,
                before: null,
                after: $changeRequest->auditSnapshot(),
                actor: $actor,
            );

            return $changeRequest;
        });
    }
}
