<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateHouseholdBillingStartMonth
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Household $household, string $billingStartMonth, User $actor): Household
    {
        return DB::transaction(function () use ($household, $billingStartMonth, $actor): Household {
            /** @var Household $locked */
            $locked = Household::query()
                ->whereKey($household->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newStart = CarbonImmutable::createFromFormat('!Y-m', $billingStartMonth)->startOfMonth();

            /** @var DuesPayment|null $earliestActivePayment */
            $earliestActivePayment = DuesPayment::query()
                ->where('household_id', $locked->id)
                ->where('status', DuesPaymentStatus::Aktif->value)
                ->whereDate('period_month', '<', $newStart->toDateString())
                ->orderBy('period_month')
                ->first();

            if ($earliestActivePayment !== null) {
                $earliestMonth = $earliestActivePayment->periodMonthString();

                throw ValidationException::withMessages([
                    'billing_start_month' => "Bulan mulai tagihan tidak dapat dimajukan melewati pembayaran aktif yang sudah tercatat ({$earliestMonth}).",
                ]);
            }

            $before = [
                'public_id' => $locked->public_id,
                'billing_start_month' => $locked->billing_start_month->toDateString(),
            ];

            $locked->update([
                'billing_start_month' => $newStart->toDateString(),
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'household.billing_start_updated',
                subject: $locked,
                before: $before,
                after: [
                    'public_id' => $locked->public_id,
                    'billing_start_month' => $locked->billing_start_month->toDateString(),
                ],
                actor: $actor,
            );

            return $locked;
        });
    }
}
