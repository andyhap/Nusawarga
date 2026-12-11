<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Notifikasi\Notifications\DuesRatePending;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class ProposeDuesRate
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   dues_type_id: int,
     *   amount: int,
     *   effective_from: string
     * }  $data
     */
    public function execute(array $data, User $actor): DuesRate
    {
        return DB::transaction(function () use ($data, $actor): DuesRate {
            /** @var DuesType $duesType */
            $duesType = DuesType::query()->findOrFail($data['dues_type_id']);

            $effectiveFrom = CarbonImmutable::createFromFormat('!Y-m', $data['effective_from'])
                ->startOfMonth();

            $rate = DuesRate::query()->create([
                'dues_type_id' => $duesType->id,
                'amount' => $data['amount'],
                'effective_from' => $effectiveFrom->toDateString(),
                'status' => DuesRateStatus::Draf->value,
                'proposed_by' => $actor->id,
            ]);

            $rate->setRelation('duesType', $duesType);

            $this->auditLogger->log(
                action: 'dues_rate.proposed',
                subject: $rate,
                before: null,
                after: $rate->auditSnapshot(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($rate): void {
                $recipients = User::query()
                    ->where('is_active', true)
                    ->whereHas('userRoles', static function ($query): void {
                        $query->where('role', Role::Ketua->value);
                    })
                    ->get();

                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new DuesRatePending($rate));
                }
            });

            return $rate;
        });
    }
}
