<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteDuesRate
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(DuesRate $rate, User $actor): void
    {
        DB::transaction(function () use ($rate, $actor): void {
            /** @var DuesRate $locked */
            $locked = DuesRate::query()
                ->whereKey($rate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tarif berstatus draf yang dapat dihapus.',
                ]);
            }

            $before = $locked->auditSnapshot();

            $this->auditLogger->log(
                action: 'dues_rate.deleted',
                subject: $locked,
                before: $before,
                after: null,
                actor: $actor,
            );

            $locked->delete();
        });
    }
}
