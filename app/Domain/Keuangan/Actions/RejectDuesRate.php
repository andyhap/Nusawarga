<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RejectDuesRate
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(DuesRate $rate, string $decisionNote, User $actor): DuesRate
    {
        return DB::transaction(function () use ($rate, $decisionNote, $actor): DuesRate {
            /** @var DuesRate $locked */
            $locked = DuesRate::query()
                ->whereKey($rate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tarif berstatus draf yang dapat ditolak.',
                ]);
            }

            $note = trim($decisionNote);

            if ($note === '') {
                throw ValidationException::withMessages([
                    'decision_note' => 'Catatan penolakan wajib diisi.',
                ]);
            }

            $before = $locked->auditSnapshot();

            $locked->update([
                'status' => DuesRateStatus::Ditolak->value,
                'approved_by' => $actor->id,
                'approved_at' => Date::now(),
                'decision_note' => $note,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'dues_rate.rejected',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
