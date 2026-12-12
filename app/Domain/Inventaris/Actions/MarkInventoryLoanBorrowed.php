<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarkInventoryLoanBorrowed
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(InventoryLoan $loan, User $actor): InventoryLoan
    {
        return DB::transaction(function () use ($loan, $actor): InventoryLoan {
            /** @var InventoryLoan $lockedLoan */
            $lockedLoan = InventoryLoan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedLoan->status->canMarkBorrowed()) {
                throw ValidationException::withMessages([
                    'status' => "Peminjaman berstatus {$lockedLoan->status->label()} tidak dapat ditandai dipinjam.",
                ]);
            }

            $before = $lockedLoan->auditSnapshot();

            $lockedLoan->update([
                'status' => InventoryLoanStatus::Dipinjam->value,
                'borrowed_at' => CarbonImmutable::now(),
            ]);

            $lockedLoan->refresh();

            $this->auditLogger->log(
                action: 'inventory_loan.borrowed',
                subject: $lockedLoan,
                before: $before,
                after: $lockedLoan->auditSnapshot(),
                actor: $actor,
            );

            return $lockedLoan;
        });
    }
}
