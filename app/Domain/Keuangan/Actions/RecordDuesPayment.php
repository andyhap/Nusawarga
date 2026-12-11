<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentMethod;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesPaymentBatch;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordDuesPayment
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   household_id: int,
     *   paid_on: string,
     *   method: string,
     *   kind: string,
     *   note?: string|null,
     *   items: list<array{dues_type_id: int, period_month: string}>
     * }  $data
     */
    public function execute(array $data, User $actor, ?int $replacesPaymentId = null): DuesPaymentBatch
    {
        return DB::transaction(function () use ($data, $actor, $replacesPaymentId): DuesPaymentBatch {
            /** @var Household $household */
            $household = Household::query()
                ->with('headOfFamily')
                ->whereKey($data['household_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($household->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'household_public_id' => 'Hanya KK berstatus aktif yang dapat dicatat pembayarannya.',
                ]);
            }

            $kind = DuesPaymentKind::from($data['kind']);
            $method = DuesPaymentMethod::from($data['method']);
            $paidOn = CarbonImmutable::createFromFormat('!Y-m-d', $data['paid_on']);
            $note = isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null;

            if ($kind === DuesPaymentKind::Keringanan && $note === null) {
                throw ValidationException::withMessages([
                    'note' => 'Keterangan wajib diisi untuk pencatatan keringanan.',
                ]);
            }

            $items = $data['items'];

            if ($items === []) {
                throw ValidationException::withMessages([
                    'items' => 'Pilih minimal satu bulan iuran.',
                ]);
            }

            $duesTypeIds = array_values(array_unique(array_map(
                static fn (array $item): int => $item['dues_type_id'],
                $items,
            )));

            /** @var array<int, DuesType> $duesTypes */
            $duesTypes = DuesType::query()
                ->whereIn('id', $duesTypeIds)
                ->get()
                ->keyBy('id')
                ->all();

            $billingStart = $household->billing_start_month->startOfMonth();
            $seenKeys = [];
            $preparedItems = [];

            foreach ($items as $item) {
                $duesTypeId = $item['dues_type_id'];
                $periodMonth = CarbonImmutable::createFromFormat('!Y-m', $item['period_month'])->startOfMonth();
                $periodString = $periodMonth->format('Y-m');
                $pairKey = "{$duesTypeId}:{$periodString}";

                if (isset($seenKeys[$pairKey])) {
                    throw ValidationException::withMessages([
                        'items' => "Bulan {$periodString} dipilih lebih dari satu kali untuk jenis iuran yang sama.",
                    ]);
                }

                $seenKeys[$pairKey] = true;

                if (! isset($duesTypes[$duesTypeId])) {
                    throw ValidationException::withMessages([
                        'items' => 'Jenis iuran tidak ditemukan.',
                    ]);
                }

                $duesType = $duesTypes[$duesTypeId];

                if ($periodMonth->lt($billingStart)) {
                    throw ValidationException::withMessages([
                        'items' => "Bulan {$periodString} berada sebelum bulan mulai tagihan KK ({$billingStart->format('Y-m')}).",
                    ]);
                }

                $alreadyPaid = DuesPayment::query()
                    ->where('household_id', $household->id)
                    ->where('dues_type_id', $duesType->id)
                    ->whereDate('period_month', $periodMonth->toDateString())
                    ->where('status', DuesPaymentStatus::Aktif->value)
                    ->exists();

                if ($alreadyPaid) {
                    throw ValidationException::withMessages([
                        'items' => "Pembayaran {$duesType->name} bulan {$periodString} sudah lunas.",
                    ]);
                }

                $rate = $duesType->effectiveRateForMonth($periodMonth);

                if ($rate === null) {
                    throw ValidationException::withMessages([
                        'items' => "Belum ada tarif disetujui yang berlaku untuk {$duesType->name} pada bulan {$periodString}.",
                    ]);
                }

                $preparedItems[] = [
                    'dues_type' => $duesType,
                    'period_month' => $periodMonth,
                    'period_string' => $periodString,
                    'amount' => $kind === DuesPaymentKind::Bayar ? $rate->amount : 0,
                ];
            }

            $isSelfHousehold = $actor->household_id !== null && $actor->household_id === $household->id;
            $totalAmount = array_sum(array_map(
                static fn (array $prepared): int => $prepared['amount'],
                $preparedItems,
            ));

            $batch = DuesPaymentBatch::query()->create([
                'household_id' => $household->id,
                'paid_on' => $paidOn->toDateString(),
                'method' => $method->value,
                'note' => $note,
                'total_amount' => $totalAmount,
                'recorded_by' => $actor->id,
                'is_self_household' => $isSelfHousehold,
            ]);

            $createdPayments = [];
            /** @var array<int, array{dues_type: DuesType, amount: int, months: list<string>}> $cashGroups */
            $cashGroups = [];

            foreach ($preparedItems as $prepared) {
                /** @var DuesType $duesType */
                $duesType = $prepared['dues_type'];
                /** @var CarbonImmutable $periodMonth */
                $periodMonth = $prepared['period_month'];
                $periodString = $prepared['period_string'];
                $amount = $prepared['amount'];

                try {
                    $payment = DuesPayment::query()->create([
                        'batch_id' => $batch->id,
                        'household_id' => $household->id,
                        'dues_type_id' => $duesType->id,
                        'period_month' => $periodMonth->toDateString(),
                        'amount' => $amount,
                        'kind' => $kind->value,
                        'note' => $note,
                        'status' => DuesPaymentStatus::Aktif->value,
                        'replaces_payment_id' => $replacesPaymentId,
                        'recorded_by' => $actor->id,
                        'is_self_household' => $isSelfHousehold,
                    ]);
                } catch (QueryException $exception) {
                    if ($this->isUniqueViolation($exception)) {
                        throw ValidationException::withMessages([
                            'items' => "Pembayaran {$duesType->name} bulan {$periodString} sudah lunas.",
                        ]);
                    }

                    throw $exception;
                }

                $createdPayments[] = $payment;

                if ($kind === DuesPaymentKind::Bayar) {
                    if (! isset($cashGroups[$duesType->id])) {
                        $cashGroups[$duesType->id] = [
                            'dues_type' => $duesType,
                            'amount' => 0,
                            'months' => [],
                        ];
                    }

                    $cashGroups[$duesType->id]['amount'] += $amount;
                    $cashGroups[$duesType->id]['months'][] = $periodString;
                }
            }

            $headName = $household->headOfFamily !== null
                ? $household->headOfFamily->full_name
                : "KK {$household->kk_number_last4}";
            $cashEntryIds = [];

            foreach ($cashGroups as $group) {
                $duesType = $group['dues_type'];
                $months = $group['months'];
                sort($months);
                $monthsLabel = implode(', ', $months);

                try {
                    $entry = CashEntry::query()->create([
                        'entry_date' => $paidOn->toDateString(),
                        'direction' => CashDirection::Masuk->value,
                        'amount' => $group['amount'],
                        'dues_type_id' => $duesType->id,
                        'category_id' => null,
                        'description' => "Iuran {$duesType->name} ({$monthsLabel}) — {$headName}",
                        'source' => CashEntrySource::Iuran->value,
                        'dues_payment_batch_id' => $batch->id,
                        'recorded_by' => $actor->id,
                    ]);
                } catch (QueryException $exception) {
                    if ($this->isLockedMonthViolation($exception)) {
                        throw ValidationException::withMessages([
                            'paid_on' => 'Bulan pada tanggal bayar sudah terkunci oleh laporan kas. Gunakan tanggal di bulan berjalan.',
                        ]);
                    }

                    throw $exception;
                }

                $cashEntryIds[] = $entry->public_id;
            }

            $this->auditLogger->log(
                action: $kind === DuesPaymentKind::Keringanan ? 'dues_payment.relief_recorded' : 'dues_payment.recorded',
                subject: $batch,
                before: null,
                after: [
                    ...$batch->auditSnapshot(),
                    'kind' => $kind->value,
                    'replaces_payment_id' => $replacesPaymentId,
                    'payments' => array_map(
                        static fn (DuesPayment $payment): array => [
                            'public_id' => $payment->public_id,
                            'dues_type_id' => $payment->dues_type_id,
                            'period_month' => $payment->periodMonthString(),
                            'amount' => $payment->amount,
                        ],
                        $createdPayments,
                    ),
                    'cash_entry_public_ids' => $cashEntryIds,
                ],
                actor: $actor,
            );

            return $batch->load(['payments.duesType', 'cashEntries']);
        });
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23505';
    }

    private function isLockedMonthViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === 'P0001'
            && str_contains($exception->getMessage(), 'Bulan kas sudah terkunci');
    }
}
