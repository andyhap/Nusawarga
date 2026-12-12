<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RejectCashReport
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(CashReport $report, string $rejectionNote, User $actor): CashReport
    {
        return DB::transaction(function () use ($report, $rejectionNote, $actor): CashReport {
            /** @var CashReport $locked */
            $locked = CashReport::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isSubmitted()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan kas berstatus diajukan yang dapat ditolak.',
                ]);
            }

            $note = trim($rejectionNote);

            if ($note === '') {
                throw ValidationException::withMessages([
                    'rejection_note' => 'Catatan penolakan wajib diisi.',
                ]);
            }

            $before = $locked->auditSnapshot();

            $locked->update([
                'status' => CashReportStatus::Ditolak->value,
                'approved_by' => $actor->id,
                'approved_at' => Date::now(),
                'rejection_note' => $note,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'cash_report.rejected',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
