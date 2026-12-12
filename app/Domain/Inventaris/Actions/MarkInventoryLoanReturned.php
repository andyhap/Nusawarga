<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarkInventoryLoanReturned
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryLoan $loan,
        InventoryCondition $returnCondition,
        ?string $returnNote,
        bool $updateItemCondition,
        User $actor,
    ): InventoryLoan {
        $trimmedNote = $returnNote !== null ? trim($returnNote) : null;

        return DB::transaction(function () use ($loan, $returnCondition, $trimmedNote, $updateItemCondition, $actor): InventoryLoan {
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

            if (! $lockedLoan->status->canMarkReturned()) {
                throw ValidationException::withMessages([
                    'status' => "Peminjaman berstatus {$lockedLoan->status->label()} tidak dapat ditandai dikembalikan.",
                ]);
            }

            $before = $lockedLoan->auditSnapshot();

            $lockedLoan->update([
                'status' => InventoryLoanStatus::Dikembalikan->value,
                'returned_at' => CarbonImmutable::now(),
                'return_condition' => $returnCondition->value,
                'return_note' => $trimmedNote !== '' ? $trimmedNote : null,
            ]);

            $lockedLoan->refresh();

            $itemConditionUpdated = false;

            if ($updateItemCondition && $lockedItem->condition !== $returnCondition) {
                $itemBefore = $lockedItem->auditSnapshot();
                $lockedItem->update([
                    'condition' => $returnCondition->value,
                ]);
                $lockedItem->refresh();
                $itemConditionUpdated = true;

                $this->auditLogger->log(
                    action: 'inventory_item.updated',
                    subject: $lockedItem,
                    before: $itemBefore,
                    after: $lockedItem->auditSnapshot(),
                    actor: $actor,
                );
            }

            $this->auditLogger->log(
                action: 'inventory_loan.returned',
                subject: $lockedLoan,
                before: $before,
                after: [
                    ...$lockedLoan->auditSnapshot(),
                    'item_condition_updated' => $itemConditionUpdated,
                ],
                actor: $actor,
            );

            return $lockedLoan;
        });
    }
}
