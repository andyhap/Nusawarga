<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\DataChangeFieldAllowlist;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DecideDataChangeRequest
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        DataChangeRequest $changeRequest,
        string $decision,
        ?string $reviewNote,
        User $actor,
    ): DataChangeRequest {
        if (! in_array($decision, [DataChangeRequestStatus::Disetujui->value, DataChangeRequestStatus::Ditolak->value], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan harus disetujui atau ditolak.',
            ]);
        }

        return DB::transaction(function () use ($changeRequest, $decision, $reviewNote, $actor): DataChangeRequest {
            /** @var DataChangeRequest $locked */
            $locked = DataChangeRequest::query()
                ->whereKey($changeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actor->household_id !== null && $locked->household_id === $actor->household_id) {
                throw new AuthorizationException('Pengurus tidak dapat memutuskan pengajuan perubahan data KK sendiri.');
            }

            if ($locked->status !== DataChangeRequestStatus::Menunggu) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan perubahan ini sudah diputuskan.',
                ]);
            }

            $requestBefore = $locked->auditSnapshot();
            $trimmedNote = $reviewNote !== null && trim($reviewNote) !== '' ? trim($reviewNote) : null;

            if ($decision === DataChangeRequestStatus::Ditolak->value) {
                if ($trimmedNote === null) {
                    throw ValidationException::withMessages([
                        'review_note' => 'Alasan penolakan wajib diisi.',
                    ]);
                }

                $locked->status = DataChangeRequestStatus::Ditolak;
                $locked->reviewed_by = $actor->id;
                $locked->reviewed_at = now();
                $locked->review_note = $trimmedNote;
                $locked->save();

                $this->auditLogger->log(
                    action: 'data_change_request.rejected',
                    subject: $locked,
                    before: $requestBefore,
                    after: $locked->auditSnapshot(),
                    actor: $actor,
                );

                return $locked;
            }

            /** @var Household $household */
            $household = Household::query()
                ->whereKey($locked->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $resident = null;

            if ($locked->resident_id !== null) {
                /** @var Resident $resident */
                $resident = Resident::query()
                    ->whereKey($locked->resident_id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $validatedChanges = DataChangeFieldAllowlist::validateStoredChanges($locked->changes, $resident);

            if ($resident !== null) {
                $targetBefore = $resident->auditSnapshot();

                foreach ($validatedChanges as $field => $value) {
                    match ($field) {
                        'education' => $resident->education = (string) $value,
                        'occupation' => $resident->occupation = (string) $value,
                        'marital_status' => $resident->marital_status = MaritalStatus::from((string) $value),
                        'blood_type' => $resident->blood_type = BloodType::from((string) $value),
                        default => null,
                    };
                }

                $resident->save();
                $targetAfter = $resident->auditSnapshot();
                $targetType = 'resident';
            } else {
                $targetBefore = $household->auditSnapshot();

                foreach ($validatedChanges as $field => $value) {
                    match ($field) {
                        'address' => $household->address = (string) $value,
                        'whatsapp_number' => $household->whatsapp_number = $value,
                        default => null,
                    };
                }

                $household->save();
                $targetAfter = $household->auditSnapshot();
                $targetType = 'household';
            }

            $locked->status = DataChangeRequestStatus::Disetujui;
            $locked->reviewed_by = $actor->id;
            $locked->reviewed_at = now();
            $locked->review_note = $trimmedNote;
            $locked->save();

            $this->auditLogger->log(
                action: 'data_change_request.approved',
                subject: $locked,
                before: [
                    'request' => $requestBefore,
                    'target_type' => $targetType,
                    'target' => $targetBefore,
                ],
                after: [
                    'request' => $locked->auditSnapshot(),
                    'target_type' => $targetType,
                    'target' => $targetAfter,
                ],
                actor: $actor,
            );

            return $locked;
        });
    }
}
