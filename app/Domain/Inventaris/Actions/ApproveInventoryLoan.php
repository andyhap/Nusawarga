<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Inventaris\Services\InventoryAvailabilityService;
use App\Domain\Notifikasi\Notifications\LoanDecided;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApproveInventoryLoan
{
    public function __construct(
        private readonly InventoryAvailabilityService $availabilityService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryLoan $loan,
        User $actor,
        ?string $note = null,
    ): InventoryLoan {
        $trimmedNote = $note !== null ? trim($note) : null;

        return DB::transaction(function () use ($loan, $actor, $trimmedNote): InventoryLoan {
            /** @var InventoryItem $lockedItem */
            $lockedItem = InventoryItem::query()
                ->whereKey($loan->item_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var InventoryLoan $lockedLoan */
            $lockedLoan = InventoryLoan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedLoan->status->canApprove()) {
                throw ValidationException::withMessages([
                    'status' => "Peminjaman berstatus {$lockedLoan->status->label()} tidak dapat disetujui.",
                ]);
            }

            if (! $lockedItem->is_active) {
                throw ValidationException::withMessages([
                    'status' => 'Barang inventaris sedang tidak aktif sehingga pengajuan tidak dapat disetujui.',
                ]);
            }

            $available = $this->availabilityService->availableUnits(
                $lockedItem,
                $lockedLoan->start_date,
                $lockedLoan->end_date,
                $lockedLoan->id,
            );

            if ($lockedLoan->quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok barang tidak mencukupi pada rentang tanggal tersebut. Tersedia {$available} dari {$lockedItem->total_units} unit.",
                ]);
            }

            $before = $lockedLoan->auditSnapshot();

            $lockedLoan->update([
                'status' => InventoryLoanStatus::Disetujui->value,
                'decided_by' => $actor->id,
                'decided_at' => CarbonImmutable::now(),
                'decision_note' => $trimmedNote !== '' ? $trimmedNote : null,
            ]);

            $lockedLoan->refresh();
            $lockedLoan->setRelation('item', $lockedItem);

            $this->auditLogger->log(
                action: 'inventory_loan.approved',
                subject: $lockedLoan,
                before: $before,
                after: $lockedLoan->auditSnapshot(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($lockedLoan): void {
                $requester = User::query()->find($lockedLoan->requested_by)
                    ?? User::query()->where('household_id', $lockedLoan->household_id)->first();

                if ($requester !== null) {
                    $requester->notify(new LoanDecided($lockedLoan));
                }
            });

            return $lockedLoan;
        });
    }
}
