<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Notifikasi\Notifications\LoanDecided;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RejectInventoryLoan
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryLoan $loan,
        string $reason,
        User $actor,
    ): InventoryLoan {
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'decision_note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($loan, $trimmedReason, $actor): InventoryLoan {
            /** @var InventoryLoan $lockedLoan */
            $lockedLoan = InventoryLoan::query()
                ->with('item')
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedLoan->status->canReject()) {
                throw ValidationException::withMessages([
                    'status' => "Peminjaman berstatus {$lockedLoan->status->label()} tidak dapat ditolak.",
                ]);
            }

            $before = $lockedLoan->auditSnapshot();

            $lockedLoan->update([
                'status' => InventoryLoanStatus::Ditolak->value,
                'decided_by' => $actor->id,
                'decided_at' => CarbonImmutable::now(),
                'decision_note' => $trimmedReason,
            ]);

            $lockedLoan->refresh();
            $lockedLoan->load('item');

            $this->auditLogger->log(
                action: 'inventory_loan.rejected',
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
