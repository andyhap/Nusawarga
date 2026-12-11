<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApproveDuesRate
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(DuesRate $rate, User $actor, ?string $decisionNote = null): DuesRate
    {
        return DB::transaction(function () use ($rate, $actor, $decisionNote): DuesRate {
            /** @var DuesRate $locked */
            $locked = DuesRate::query()
                ->whereKey($rate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tarif berstatus draf yang dapat disetujui.',
                ]);
            }

            // Kunci jenis iuran agar dua persetujuan bersamaan tidak meloloskan bulan berlaku yang sama.
            DuesType::query()
                ->whereKey($locked->dues_type_id)
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateApprovedExists = DuesRate::query()
                ->where('dues_type_id', $locked->dues_type_id)
                ->where('status', DuesRateStatus::Disetujui->value)
                ->whereDate('effective_from', $locked->effective_from->toDateString())
                ->exists();

            if ($duplicateApprovedExists) {
                throw ValidationException::withMessages([
                    'effective_from' => 'Sudah ada tarif disetujui dengan bulan mulai berlaku yang sama untuk jenis iuran ini.',
                ]);
            }

            $before = $locked->auditSnapshot();
            $note = is_string($decisionNote) && trim($decisionNote) !== '' ? trim($decisionNote) : null;

            $locked->update([
                'status' => DuesRateStatus::Disetujui->value,
                'approved_by' => $actor->id,
                'approved_at' => Date::now(),
                'decision_note' => $note,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'dues_rate.approved',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
