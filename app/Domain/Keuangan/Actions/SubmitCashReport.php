<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Services\CashBalanceService;
use App\Domain\Notifikasi\Notifications\CashReportPending;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class SubmitCashReport
{
    public function __construct(
        private readonly CashBalanceService $balanceService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(string $periodMonth, User $actor): CashReport
    {
        return DB::transaction(function () use ($periodMonth, $actor): CashReport {
            $timezone = (string) config('app.timezone', 'Asia/Makassar');
            $currentMonth = Date::now($timezone)->startOfMonth();
            $targetMonth = CarbonImmutable::createFromFormat('!Y-m', $periodMonth)->startOfMonth();

            if ($targetMonth->gte($currentMonth)) {
                throw ValidationException::withMessages([
                    'period_month' => 'Laporan kas hanya dapat diajukan untuk bulan yang sudah lewat.',
                ]);
            }

            /** @var CashReport|null $existing */
            $existing = CashReport::query()
                ->whereDate('period_month', $targetMonth->toDateString())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->isSubmitted()) {
                    throw ValidationException::withMessages([
                        'period_month' => 'Laporan kas untuk bulan ini sedang menunggu persetujuan Ketua RT.',
                    ]);
                }

                if ($existing->isPublished()) {
                    throw ValidationException::withMessages([
                        'period_month' => 'Laporan kas untuk bulan ini sudah terbit.',
                    ]);
                }
            }

            // Aturan urutan: bulan X membutuhkan bulan X-1 sudah terbit, kecuali bila ini laporan pertama sistem.
            $otherReportsExist = CashReport::query()
                ->when($existing !== null, static fn ($q) => $q->whereKeyNot($existing->id))
                ->exists();

            if ($otherReportsExist) {
                $previousMonth = $targetMonth->subMonth()->startOfMonth();
                $previousPublished = CashReport::query()
                    ->whereDate('period_month', $previousMonth->toDateString())
                    ->where('status', CashReportStatus::Terbit->value)
                    ->exists();

                if (! $previousPublished) {
                    $prevLabel = $previousMonth->format('Y-m');

                    throw ValidationException::withMessages([
                        'period_month' => "Laporan bulan {$prevLabel} harus sudah terbit sebelum mengajukan laporan bulan {$periodMonth}.",
                    ]);
                }
            }

            $snapshot = $this->balanceService->buildMonthlySnapshot($targetMonth);
            $now = Date::now();

            if ($existing !== null) {
                $before = $existing->auditSnapshot();

                $existing->update([
                    'status' => CashReportStatus::Diajukan->value,
                    'snapshot' => $snapshot,
                    'submitted_by' => $actor->id,
                    'submitted_at' => $now,
                    'approved_by' => null,
                    'approved_at' => null,
                    'rejection_note' => null,
                ]);

                $existing->refresh();
                $report = $existing;
            } else {
                $before = null;
                $report = CashReport::query()->create([
                    'period_month' => $targetMonth->toDateString(),
                    'status' => CashReportStatus::Diajukan->value,
                    'snapshot' => $snapshot,
                    'submitted_by' => $actor->id,
                    'submitted_at' => $now,
                ]);
            }

            $this->auditLogger->log(
                action: 'cash_report.submitted',
                subject: $report,
                before: $before,
                after: $report->auditSnapshot(),
                actor: $actor,
            );

            DB::afterCommit(static function () use ($report): void {
                $recipients = User::query()
                    ->where('is_active', true)
                    ->whereHas('userRoles', static function ($query): void {
                        $query->where('role', Role::Ketua->value);
                    })
                    ->get();

                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new CashReportPending($report));
                }
            });

            return $report;
        });
    }
}
