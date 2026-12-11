<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesPaymentBatch;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidDuesPayment
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly RecordDuesPayment $recordDuesPayment,
    ) {}

    /**
     * @param  array{
     *   paid_on: string,
     *   method: string,
     *   kind: string,
     *   note?: string|null,
     *   dues_type_id?: int|null,
     *   period_month?: string|null
     * }|null  $replacement
     * @return array{payment: DuesPayment, reversal_entry: CashEntry|null, replacement_batch: DuesPaymentBatch|null}
     */
    public function execute(
        DuesPayment $payment,
        string $voidReason,
        User $actor,
        ?array $replacement = null,
    ): array {
        return DB::transaction(function () use ($payment, $voidReason, $actor, $replacement): array {
            /** @var DuesPayment $locked */
            $locked = DuesPayment::query()
                ->with(['duesType', 'household.headOfFamily'])
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $reason = trim($voidReason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'void_reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            $before = $locked->auditSnapshot();

            $locked->update([
                'status' => DuesPaymentStatus::Dibatalkan->value,
                'voided_by' => $actor->id,
                'voided_at' => Date::now(),
                'void_reason' => $reason,
            ]);

            $locked->refresh();

            $reversalEntry = null;

            if ($locked->kind === DuesPaymentKind::Bayar) {
                $timezone = (string) config('app.timezone', 'Asia/Makassar');
                $today = Date::now($timezone)->toDateString();
                $headName = $locked->household->headOfFamily !== null
                    ? $locked->household->headOfFamily->full_name
                    : "KK {$locked->household->kk_number_last4}";

                try {
                    $reversalEntry = CashEntry::query()->create([
                        'entry_date' => $today,
                        'direction' => CashDirection::Keluar->value,
                        'amount' => $locked->amount,
                        'dues_type_id' => $locked->dues_type_id,
                        'category_id' => null,
                        'description' => "Pembalik pembatalan iuran {$locked->duesType->name} ({$locked->periodMonthString()}) — {$headName}: {$reason}",
                        'source' => CashEntrySource::Pembalik->value,
                        'dues_payment_batch_id' => $locked->batch_id,
                        'voided_dues_payment_id' => $locked->id,
                        'recorded_by' => $actor->id,
                    ]);
                } catch (QueryException $exception) {
                    if (
                        (string) $exception->getCode() === 'P0001'
                        && str_contains($exception->getMessage(), 'Bulan kas sudah terkunci')
                    ) {
                        throw ValidationException::withMessages([
                            'void_reason' => 'Bulan berjalan sedang terkunci oleh laporan kas sehingga entri pembalik tidak dapat dicatat.',
                        ]);
                    }

                    throw $exception;
                }
            }

            $this->auditLogger->log(
                action: 'dues_payment.voided',
                subject: $locked,
                before: $before,
                after: [
                    ...$locked->auditSnapshot(),
                    'reversal_cash_entry_public_id' => $reversalEntry?->public_id,
                ],
                actor: $actor,
            );

            $replacementBatch = null;

            if ($replacement !== null) {
                $replacementBatch = $this->recordDuesPayment->execute(
                    data: [
                        'household_id' => $locked->household_id,
                        'paid_on' => $replacement['paid_on'],
                        'method' => $replacement['method'],
                        'kind' => $replacement['kind'],
                        'note' => $replacement['note'] ?? null,
                        'items' => [[
                            'dues_type_id' => $replacement['dues_type_id'] ?? $locked->dues_type_id,
                            'period_month' => $replacement['period_month'] ?? $locked->periodMonthString(),
                        ]],
                    ],
                    actor: $actor,
                    replacesPaymentId: $locked->id,
                );
            }

            return [
                'payment' => $locked,
                'reversal_entry' => $reversalEntry,
                'replacement_batch' => $replacementBatch,
            ];
        });
    }
}
