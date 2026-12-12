<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Jobs\SendCashReportPublishedNotifications;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Services\CashBalanceService;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApproveCashReport
{
    public function __construct(
        private readonly CashBalanceService $balanceService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(CashReport $report, User $actor): CashReport
    {
        return DB::transaction(function () use ($report, $actor): CashReport {
            /** @var CashReport $locked */
            $locked = CashReport::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isSubmitted()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan kas berstatus diajukan yang dapat disetujui.',
                ]);
            }

            $before = $locked->auditSnapshot();
            $snapshot = $this->balanceService->buildMonthlySnapshot($locked->period_month);

            $locked->update([
                'status' => CashReportStatus::Terbit->value,
                'snapshot' => $snapshot,
                'approved_by' => $actor->id,
                'approved_at' => Date::now(),
                'rejection_note' => null,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'cash_report.approved',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($locked): void {
                SendCashReportPublishedNotifications::dispatch($locked->id);
            });

            return $locked;
        });
    }
}
