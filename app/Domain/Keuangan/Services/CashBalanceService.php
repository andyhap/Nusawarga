<?php

namespace App\Domain\Keuangan\Services;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CashBalanceService
{
    public function __construct(
        private readonly ArrearsCalculator $arrearsCalculator,
    ) {}

    /**
     * Saldo total kas dan saldo per pos (Umum + setiap jenis iuran), dihitung otomatis dari cash_entries.
     *
     * @return array{
     *   total_balance: int,
     *   by_post: list<array{dues_type_public_id: string|null, name: string, balance: int}>
     * }
     */
    public function balances(?CarbonImmutable $upToDate = null): array
    {
        $query = DB::table('cash_entries')
            ->selectRaw('dues_type_id, SUM(CASE WHEN direction = ? THEN amount ELSE -amount END) AS net_amount', [
                CashDirection::Masuk->value,
            ])
            ->groupBy('dues_type_id');

        if ($upToDate !== null) {
            $query->whereDate('entry_date', '<=', $upToDate->toDateString());
        }

        $netByTypeId = [];
        $umumBalance = 0;
        $totalBalance = 0;

        foreach ($query->get() as $row) {
            $net = (int) $row->net_amount;
            $totalBalance += $net;

            if ($row->dues_type_id === null) {
                $umumBalance = $net;
            } else {
                $netByTypeId[(int) $row->dues_type_id] = $net;
            }
        }

        $byPost = [[
            'dues_type_public_id' => null,
            'name' => 'Umum',
            'balance' => $umumBalance,
        ]];

        $duesTypes = DuesType::query()->orderBy('name')->get();

        foreach ($duesTypes as $type) {
            $byPost[] = [
                'dues_type_public_id' => $type->public_id,
                'name' => $type->name,
                'balance' => $netByTypeId[$type->id] ?? 0,
            ];
        }

        return [
            'total_balance' => $totalBalance,
            'by_post' => $byPost,
        ];
    }

    public function balanceBefore(CarbonImmutable $month): int
    {
        $firstOfMonth = $month->startOfMonth()->toDateString();

        $net = DB::table('cash_entries')
            ->whereDate('entry_date', '<', $firstOfMonth)
            ->selectRaw('COALESCE(SUM(CASE WHEN direction = ? THEN amount ELSE -amount END), 0) AS net_amount', [
                CashDirection::Masuk->value,
            ])
            ->value('net_amount');

        return (int) $net;
    }

    public function isMonthLocked(CarbonImmutable $month): bool
    {
        return CashReport::query()
            ->whereDate('period_month', $month->startOfMonth()->toDateString())
            ->whereIn('status', [
                CashReportStatus::Diajukan->value,
                CashReportStatus::Terbit->value,
            ])
            ->exists();
    }

    /**
     * Hitung snapshot laporan bulanan untuk bulan M (tanpa data identitas per KK).
     *
     * @return array{
     *   opening_balance: int,
     *   total_in: int,
     *   total_out: int,
     *   closing_balance: int,
     *   by_post: list<array{dues_type_public_id: string|null, name: string, total_in: int, total_out: int, net: int}>,
     *   by_category: list<array{category_public_id: string|null, name: string, direction: string, total: int}>,
     *   dues_compliance: array{eligible_households: int, paid_households: int, paid_percentage: float}
     * }
     */
    public function buildMonthlySnapshot(CarbonImmutable $month): array
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $openingBalance = $this->balanceBefore($start);

        $entries = CashEntry::query()
            ->with(['duesType', 'category'])
            ->whereDate('entry_date', '>=', $start->toDateString())
            ->whereDate('entry_date', '<=', $end->toDateString())
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $totalIn = 0;
        $totalOut = 0;

        /** @var array<string, array{dues_type_public_id: string|null, name: string, total_in: int, total_out: int, net: int}> $postMap */
        $postMap = [];
        /** @var array<string, array{category_public_id: string|null, name: string, direction: string, total: int}> $categoryMap */
        $categoryMap = [];

        foreach ($entries as $entry) {
            $isIn = $entry->direction === CashDirection::Masuk;

            if ($isIn) {
                $totalIn += $entry->amount;
            } else {
                $totalOut += $entry->amount;
            }

            $postKey = $entry->duesType !== null ? $entry->duesType->public_id : 'umum';
            $postName = $entry->duesType !== null ? $entry->duesType->name : 'Umum';

            if (! isset($postMap[$postKey])) {
                $postMap[$postKey] = [
                    'dues_type_public_id' => $entry->duesType?->public_id,
                    'name' => $postName,
                    'total_in' => 0,
                    'total_out' => 0,
                    'net' => 0,
                ];
            }

            if ($isIn) {
                $postMap[$postKey]['total_in'] += $entry->amount;
                $postMap[$postKey]['net'] += $entry->amount;
            } else {
                $postMap[$postKey]['total_out'] += $entry->amount;
                $postMap[$postKey]['net'] -= $entry->amount;
            }

            $categoryPublicId = $entry->category?->public_id;
            $categoryName = $entry->category !== null
                ? $entry->category->name
                : match ($entry->source->value) {
                    'iuran' => 'Penerimaan Iuran Warga',
                    'pembalik' => 'Koreksi / Pembalik',
                    default => 'Lainnya',
                };
            $categoryKey = ($categoryPublicId ?? $entry->source->value).':'.$entry->direction->value;

            if (! isset($categoryMap[$categoryKey])) {
                $categoryMap[$categoryKey] = [
                    'category_public_id' => $categoryPublicId,
                    'name' => $categoryName,
                    'direction' => $entry->direction->value,
                    'total' => 0,
                ];
            }

            $categoryMap[$categoryKey]['total'] += $entry->amount;
        }

        $closingBalance = $openingBalance + $totalIn - $totalOut;
        $compliance = $this->arrearsCalculator->paidPercentageForMonth($start);

        return [
            'opening_balance' => $openingBalance,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing_balance' => $closingBalance,
            'by_post' => array_values($postMap),
            'by_category' => array_values($categoryMap),
            'dues_compliance' => $compliance,
        ];
    }

    /**
     * Jumlah item keuangan yang menunggu persetujuan Ketua RT (draf tarif & laporan kas diajukan).
     *
     * @return array{dues_rates: int, cash_reports: int}
     */
    public function pendingApprovals(): array
    {
        return [
            'dues_rates' => DuesRate::query()
                ->where('status', DuesRateStatus::Draf->value)
                ->count(),
            'cash_reports' => CashReport::query()
                ->where('status', CashReportStatus::Diajukan->value)
                ->count(),
        ];
    }
}
