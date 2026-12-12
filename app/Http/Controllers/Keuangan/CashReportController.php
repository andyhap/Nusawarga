<?php

namespace App\Http\Controllers\Keuangan;

use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Models\CashReport;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class CashReportController extends Controller
{
    public function index(): Response
    {
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $paginator = CashReport::query()
            ->where('status', CashReportStatus::Terbit->value)
            ->orderByDesc('period_month')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('LaporanKas/Index', [
            'reports' => [
                'data' => $paginator->getCollection()->map(static function (CashReport $report) use ($timezone): array {
                    $snapshot = $report->snapshot;

                    return [
                        'public_id' => $report->public_id,
                        'period_month' => $report->periodMonthString(),
                        'opening_balance' => (int) ($snapshot['opening_balance'] ?? 0),
                        'total_in' => (int) ($snapshot['total_in'] ?? 0),
                        'total_out' => (int) ($snapshot['total_out'] ?? 0),
                        'closing_balance' => (int) ($snapshot['closing_balance'] ?? 0),
                        'paid_percentage' => (float) ($snapshot['dues_compliance']['paid_percentage'] ?? 0.0),
                        'published_at' => $report->approved_at?->setTimezone($timezone)->toIso8601String(),
                    ];
                })->values()->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
                'links' => [
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
        ]);
    }

    public function show(string $bulan): Response
    {
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        /** @var CashReport $report */
        $report = CashReport::query()
            ->whereDate('period_month', "{$bulan}-01")
            ->where('status', CashReportStatus::Terbit->value)
            ->firstOrFail();

        return Inertia::render('LaporanKas/Show', [
            'report' => [
                'public_id' => $report->public_id,
                'period_month' => $report->periodMonthString(),
                'published_at' => $report->approved_at?->setTimezone($timezone)->toIso8601String(),
                'snapshot' => $report->snapshot,
            ],
        ]);
    }
}
