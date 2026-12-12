<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Keuangan\Actions\ApproveCashReport;
use App\Domain\Keuangan\Actions\RejectCashReport;
use App\Domain\Keuangan\Actions\SubmitCashReport;
use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Services\CashBalanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\RejectCashReportRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CashReportController extends Controller
{
    public function index(Request $request, CashBalanceService $balanceService): Response
    {
        Gate::authorize('viewAnyPengurus', CashReport::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $currentMonth = Date::now($timezone)->startOfMonth();
        $lastPastMonth = $currentMonth->subMonth()->startOfMonth();

        $reports = CashReport::query()
            ->with(['submitter.household', 'approver.household'])
            ->orderByDesc('period_month')
            ->get();

        $canSubmit = $actor->can('submit', CashReport::class);
        $canApprove = $actor->isKetua();

        // Tentukan bulan berikutnya yang bisa diajukan (bulan pertama: bulan lalu, atau bulan setelah laporan terbit terakhir)
        $latestPublished = $reports->first(static fn (CashReport $r): bool => $r->isPublished());
        $nextSubmittableMonth = null;

        if ($reports->isEmpty()) {
            $nextSubmittableMonth = $lastPastMonth->format('Y-m');
        } elseif ($latestPublished !== null) {
            $candidate = $latestPublished->period_month->addMonth()->startOfMonth();

            if ($candidate->lt($currentMonth)) {
                $candidateReport = $reports->first(
                    static fn (CashReport $r): bool => $r->periodMonthString() === $candidate->format('Y-m'),
                );

                if ($candidateReport === null || $candidateReport->isRejected()) {
                    $nextSubmittableMonth = $candidate->format('Y-m');
                }
            }
        }

        $nextPreview = null;

        if ($nextSubmittableMonth !== null) {
            $previewMonth = CarbonImmutable::createFromFormat('!Y-m', $nextSubmittableMonth)->startOfMonth();
            $nextPreview = [
                'period_month' => $nextSubmittableMonth,
                'snapshot' => $balanceService->buildMonthlySnapshot($previewMonth),
                'can_submit' => $canSubmit,
            ];
        }

        $rows = $reports->map(static fn (CashReport $report): array => [
            'public_id' => $report->public_id,
            'period_month' => $report->periodMonthString(),
            'status' => $report->status->value,
            'snapshot' => $report->snapshot,
            'submitted_by_name' => $report->submitter->displayName(),
            'submitted_at' => $report->submitted_at->setTimezone($timezone)->toIso8601String(),
            'approved_by_name' => $report->approver?->displayName(),
            'approved_at' => $report->approved_at?->setTimezone($timezone)->toIso8601String(),
            'rejection_note' => $report->rejection_note,
            'can' => [
                'resubmit' => $canSubmit && $report->status === CashReportStatus::Ditolak,
                'approve' => $canApprove && $report->status === CashReportStatus::Diajukan,
                'reject' => $canApprove && $report->status === CashReportStatus::Diajukan,
            ],
        ])->values()->all();

        return Inertia::render('Pengurus/LaporanKas/Index', [
            'reports' => $rows,
            'next_submittable' => $nextPreview,
            'current_month' => $currentMonth->format('Y-m'),
            'can' => [
                'submit' => $canSubmit,
            ],
        ]);
    }

    public function submit(Request $request, string $bulan, SubmitCashReport $action): RedirectResponse
    {
        Gate::authorize('submit', CashReport::class);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($bulan, $actor);

        return to_route('pengurus.laporan-kas.index')
            ->with('success', "Laporan kas periode {$bulan} berhasil diajukan. Bulan {$bulan} kini terkunci.");
    }

    public function approve(Request $request, string $bulan, ApproveCashReport $action): RedirectResponse
    {
        /** @var CashReport $report */
        $report = CashReport::query()
            ->whereDate('period_month', "{$bulan}-01")
            ->firstOrFail();

        Gate::authorize('approve', $report);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($report, $actor);

        return to_route('pengurus.laporan-kas.index')
            ->with('success', "Laporan kas periode {$bulan} disetujui dan diterbitkan untuk warga.");
    }

    public function reject(RejectCashReportRequest $request, string $bulan, RejectCashReport $action): RedirectResponse
    {
        /** @var CashReport $report */
        $report = CashReport::query()
            ->whereDate('period_month', "{$bulan}-01")
            ->firstOrFail();

        Gate::authorize('reject', $report);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{rejection_note: string} $validated */
        $validated = $request->validated();

        $action->execute($report, $validated['rejection_note'], $actor);

        return to_route('pengurus.laporan-kas.index')
            ->with('success', "Laporan kas periode {$bulan} ditolak. Kunci bulan dibuka kembali untuk koreksi.");
    }
}
