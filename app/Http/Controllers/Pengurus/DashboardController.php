<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Services\DocumentRequestSummaryService;
use App\Domain\Informasi\Services\PopulationStatisticsService;
use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Keuangan\Services\CashBalanceService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DocumentRequestSummaryService $documentSummary,
        CashBalanceService $cashBalanceService,
        ArrearsCalculator $arrearsCalculator,
        PopulationStatisticsService $populationStatistics,
    ): Response {
        Gate::authorize('view-dashboard');

        /** @var User $actor */
        $actor = $request->user();

        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $now = Date::now($timezone);
        $currentMonth = $now->startOfMonth();

        $documentStatusCounts = $documentSummary->statusCountsFor($actor);
        $cashBalances = $cashBalanceService->balances();
        $pendingFinance = $cashBalanceService->pendingApprovals();
        $duesCompliance = $arrearsCalculator->paidPercentageForMonth($currentMonth);
        $arrearsData = $arrearsCalculator->calculateForAllActiveHouseholds($currentMonth);
        $statistics = $populationStatistics->compute($now);

        $pendingDocuments = $documentStatusCounts[DocumentRequestStatus::Diverifikasi->value] ?? 0;

        return Inertia::render('Pengurus/Dashboard', [
            'pending_approvals' => [
                'documents' => $pendingDocuments,
                'dues_rates' => $pendingFinance['dues_rates'],
                'cash_reports' => $pendingFinance['cash_reports'],
                'total' => $pendingDocuments + $pendingFinance['dues_rates'] + $pendingFinance['cash_reports'],
            ],
            'documents' => [
                'status_counts' => $documentStatusCounts,
            ],
            'finance' => [
                'current_month' => $currentMonth->format('Y-m'),
                'cash_balance' => $cashBalances['total_balance'],
                'cash_by_post' => $cashBalances['by_post'],
                'dues_compliance' => $duesCompliance,
                'arrears' => [
                    'total_amount' => $arrearsData['total_arrears_amount'],
                    'total_months' => $arrearsData['total_arrears_months'],
                    'households_with_arrears' => count($arrearsData['by_household']),
                    'as_of_month' => $currentMonth->format('Y-m'),
                ],
            ],
            'statistics' => $statistics,
        ]);
    }
}
