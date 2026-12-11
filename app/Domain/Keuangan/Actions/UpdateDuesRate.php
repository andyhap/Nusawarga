<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateDuesRate
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   amount: int,
     *   effective_from: string
     * }  $data
     */
    public function execute(DuesRate $rate, array $data, User $actor): DuesRate
    {
        return DB::transaction(function () use ($rate, $data, $actor): DuesRate {
            /** @var DuesRate $locked */
            $locked = DuesRate::query()
                ->whereKey($rate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tarif berstatus draf yang dapat diubah.',
                ]);
            }

            $before = $locked->auditSnapshot();

            $effectiveFrom = CarbonImmutable::createFromFormat('!Y-m', $data['effective_from'])
                ->startOfMonth();

            $locked->update([
                'amount' => $data['amount'],
                'effective_from' => $effectiveFrom->toDateString(),
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'dues_rate.updated',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
