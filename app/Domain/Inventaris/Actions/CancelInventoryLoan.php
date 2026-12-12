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

final class CancelInventoryLoan
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryLoan $loan,
        User $actor,
        bool $byPengurus,
        ?string $note = null,
    ): InventoryLoan {
        $trimmedNote = $note !== null ? trim($note) : null;

        return DB::transaction(function () use ($loan, $actor, $byPengurus, $trimmedNote): InventoryLoan {
            /** @var InventoryLoan $lockedLoan */
            $lockedLoan = InventoryLoan::query()
                ->with('item')
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowed = $byPengurus
                ? $lockedLoan->status->canCancelByPengurus()
                : $lockedLoan->status->canCancelByResident();

            if (! $allowed) {
                throw ValidationException::withMessages([
                    'status' => "Peminjaman berstatus {$lockedLoan->status->label()} tidak dapat dibatalkan.",
                ]);
            }

            $before = $lockedLoan->auditSnapshot();

            $updates = [
                'status' => InventoryLoanStatus::Dibatalkan->value,
            ];

            if ($byPengurus) {
                $updates['decided_by'] = $actor->id;
                $updates['decided_at'] = CarbonImmutable::now();

                if ($trimmedNote !== null && $trimmedNote !== '') {
                    $updates['decision_note'] = $trimmedNote;
                }
            }

            $lockedLoan->update($updates);
            $lockedLoan->refresh();
            $lockedLoan->load('item');

            $this->auditLogger->log(
                action: 'inventory_loan.cancelled',
                subject: $lockedLoan,
                before: $before,
                after: [
                    ...$lockedLoan->auditSnapshot(),
                    'by_pengurus' => $byPengurus,
                ],
                actor: $actor,
            );

            if ($byPengurus) {
                DB::afterCommit(static function () use ($lockedLoan): void {
                    $requester = User::query()->find($lockedLoan->requested_by)
                        ?? User::query()->where('household_id', $lockedLoan->household_id)->first();

                    if ($requester !== null) {
                        $requester->notify(new LoanDecided($lockedLoan));
                    }
                });
            }

            return $lockedLoan;
        });
    }
}
