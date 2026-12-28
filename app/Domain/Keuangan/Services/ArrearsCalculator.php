<?php

namespace App\Domain\Keuangan\Services;

use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ArrearsCalculator
{
    /**
     * Hitung tunggakan satu KK aktif hingga bulan acuan (inklusif).
     *
     * @return array{
     *   total_arrears_months: int,
     *   total_arrears_amount: int,
     *   by_type: array<int, array{
     *     dues_type_id: int,
     *     dues_type_public_id: string,
     *     dues_type_name: string,
     *     unpaid_months: list<string>,
     *     unpaid_count: int,
     *     arrears_amount: int
     *   }>
     * }
     */
    public function calculateForHousehold(Household $household, CarbonImmutable $asOfMonth): array
    {
        $asOfDate = $asOfMonth->startOfMonth()->toDateString();

        $activeTypes = DuesType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $byType = [];

        foreach ($activeTypes as $type) {
            $byType[$type->id] = [
                'dues_type_id' => $type->id,
                'dues_type_public_id' => $type->public_id,
                'dues_type_name' => $type->name,
                'unpaid_months' => [],
                'unpaid_count' => 0,
                'arrears_amount' => 0,
            ];
        }

        if ($household->status !== HouseholdStatus::Aktif || $activeTypes->isEmpty()) {
            return [
                'total_arrears_months' => 0,
                'total_arrears_amount' => 0,
                'by_type' => $byType,
            ];
        }

        /** @var list<object{dues_type_id: int, period_month: string, rate_amount: int}> $rows */
        $rows = DB::select(<<<'SQL'
            SELECT
                dt.id AS dues_type_id,
                to_char(gs.period_month::date, 'YYYY-MM') AS period_month,
                r.amount AS rate_amount
            FROM households h
            CROSS JOIN dues_types dt
            CROSS JOIN LATERAL generate_series(
                h.billing_start_month,
                ?::date,
                interval '1 month'
            ) AS gs(period_month)
            LEFT JOIN LATERAL (
                SELECT dr.amount
                FROM dues_rates dr
                WHERE dr.dues_type_id = dt.id
                  AND dr.status = ?
                  AND dr.effective_from <= gs.period_month::date
                ORDER BY dr.effective_from DESC, dr.id DESC
                LIMIT 1
            ) r ON true
            WHERE h.id = ?
              AND h.status = ?
              AND dt.is_active = true
              AND h.billing_start_month <= ?::date
              AND r.amount IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM dues_payments dp
                  WHERE dp.household_id = h.id
                    AND dp.dues_type_id = dt.id
                    AND dp.period_month = gs.period_month::date
                    AND dp.status = ?
              )
            ORDER BY dt.name ASC, gs.period_month ASC
        SQL, [
            $asOfDate,
            DuesRateStatus::Disetujui->value,
            $household->id,
            HouseholdStatus::Aktif->value,
            $asOfDate,
            DuesPaymentStatus::Aktif->value,
        ]);

        $totalMonths = 0;
        $totalAmount = 0;

        foreach ($rows as $row) {
            $typeId = (int) $row->dues_type_id;
            $amount = (int) $row->rate_amount;

            if (! isset($byType[$typeId])) {
                continue;
            }

            $byType[$typeId]['unpaid_months'][] = (string) $row->period_month;
            $byType[$typeId]['unpaid_count']++;
            $byType[$typeId]['arrears_amount'] += $amount;

            $totalMonths++;
            $totalAmount += $amount;
        }

        return [
            'total_arrears_months' => $totalMonths,
            'total_arrears_amount' => $totalAmount,
            'by_type' => $byType,
        ];
    }

    /**
     * Rekap tunggakan seluruh KK aktif (dapat difilter per jenis iuran).
     *
     * @return array{
     *   by_household: array<int, array{
     *     total_arrears_months: int,
     *     total_arrears_amount: int,
     *     by_type: array<int, array{
     *       dues_type_id: int,
     *       dues_type_public_id: string,
     *       dues_type_name: string,
     *       unpaid_months: list<string>,
     *       unpaid_count: int,
     *       arrears_amount: int
     *     }>
     *   }>,
     *   total_arrears_months: int,
     *   total_arrears_amount: int
     * }
     */
    public function calculateForAllActiveHouseholds(CarbonImmutable $asOfMonth, ?int $duesTypeId = null): array
    {
        $asOfDate = $asOfMonth->startOfMonth()->toDateString();

        $typesQuery = DuesType::query()
            ->where('is_active', true)
            ->orderBy('name');

        if ($duesTypeId !== null) {
            $typesQuery->whereKey($duesTypeId);
        }

        $types = $typesQuery->get()->keyBy('id');

        if ($types->isEmpty()) {
            return [
                'by_household' => [],
                'total_arrears_months' => 0,
                'total_arrears_amount' => 0,
            ];
        }

        $bindings = [
            $asOfDate,
            DuesRateStatus::Disetujui->value,
            HouseholdStatus::Aktif->value,
            $asOfDate,
            DuesPaymentStatus::Aktif->value,
        ];

        $typeFilterSql = '';

        if ($duesTypeId !== null) {
            $typeFilterSql = ' AND dt.id = ?';
            $bindings[] = $duesTypeId;
        }

        /** @var list<object{household_id: int, dues_type_id: int, period_month: string, rate_amount: int}> $rows */
        $rows = DB::select(<<<SQL
            SELECT
                h.id AS household_id,
                dt.id AS dues_type_id,
                to_char(gs.period_month::date, 'YYYY-MM') AS period_month,
                r.amount AS rate_amount
            FROM households h
            CROSS JOIN dues_types dt
            CROSS JOIN LATERAL generate_series(
                h.billing_start_month,
                ?::date,
                interval '1 month'
            ) AS gs(period_month)
            LEFT JOIN LATERAL (
                SELECT dr.amount
                FROM dues_rates dr
                WHERE dr.dues_type_id = dt.id
                  AND dr.status = ?
                  AND dr.effective_from <= gs.period_month::date
                ORDER BY dr.effective_from DESC, dr.id DESC
                LIMIT 1
            ) r ON true
            WHERE h.status = ?
              AND dt.is_active = true
              AND h.billing_start_month <= ?::date
              AND r.amount IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM dues_payments dp
                  WHERE dp.household_id = h.id
                    AND dp.dues_type_id = dt.id
                    AND dp.period_month = gs.period_month::date
                    AND dp.status = ?
              )
              {$typeFilterSql}
            ORDER BY h.id ASC, dt.name ASC, gs.period_month ASC
        SQL, $bindings);

        $byHousehold = [];
        $grandMonths = 0;
        $grandAmount = 0;

        foreach ($rows as $row) {
            $householdId = (int) $row->household_id;
            $typeId = (int) $row->dues_type_id;
            $amount = (int) $row->rate_amount;
            /** @var DuesType|null $type */
            $type = $types->get($typeId);

            if ($type === null) {
                continue;
            }

            if (! isset($byHousehold[$householdId])) {
                $byHousehold[$householdId] = [
                    'total_arrears_months' => 0,
                    'total_arrears_amount' => 0,
                    'by_type' => [],
                ];
            }

            if (! isset($byHousehold[$householdId]['by_type'][$typeId])) {
                $byHousehold[$householdId]['by_type'][$typeId] = [
                    'dues_type_id' => $type->id,
                    'dues_type_public_id' => $type->public_id,
                    'dues_type_name' => $type->name,
                    'unpaid_months' => [],
                    'unpaid_count' => 0,
                    'arrears_amount' => 0,
                ];
            }

            $byHousehold[$householdId]['by_type'][$typeId]['unpaid_months'][] = (string) $row->period_month;
            $byHousehold[$householdId]['by_type'][$typeId]['unpaid_count']++;
            $byHousehold[$householdId]['by_type'][$typeId]['arrears_amount'] += $amount;
            $byHousehold[$householdId]['total_arrears_months']++;
            $byHousehold[$householdId]['total_arrears_amount'] += $amount;

            $grandMonths++;
            $grandAmount += $amount;
        }

        return [
            'by_household' => $byHousehold,
            'total_arrears_months' => $grandMonths,
            'total_arrears_amount' => $grandAmount,
        ];
    }

    /**
     * Persentase KK aktif yang lunas penuh pada bulan M (untuk laporan kas bulanan dan dashboard Ketua).
     *
     * @return array{eligible_households: int, paid_households: int, paid_percentage: float}
     */
    public function paidPercentageForMonth(CarbonImmutable $month): array
    {
        $monthDate = $month->startOfMonth()->toDateString();

        /** @var object{eligible_count: int, unpaid_count: int}|null $result */
        $result = DB::selectOne(<<<'SQL'
            WITH billable_types AS (
                SELECT dt.id
                FROM dues_types dt
                WHERE dt.is_active = true
                  AND EXISTS (
                      SELECT 1
                      FROM dues_rates dr
                      WHERE dr.dues_type_id = dt.id
                        AND dr.status = ?
                        AND dr.effective_from <= ?::date
                  )
            ),
            eligible_households AS (
                SELECT h.id
                FROM households h
                WHERE h.status = ?
                  AND h.billing_start_month <= ?::date
            )
            SELECT
                (SELECT COUNT(*) FROM eligible_households) AS eligible_count,
                (
                    SELECT COUNT(DISTINCT eh.id)
                    FROM eligible_households eh
                    CROSS JOIN billable_types bt
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM dues_payments dp
                        WHERE dp.household_id = eh.id
                          AND dp.dues_type_id = bt.id
                          AND dp.period_month = ?::date
                          AND dp.status = ?
                    )
                ) AS unpaid_count
        SQL, [
            DuesRateStatus::Disetujui->value,
            $monthDate,
            HouseholdStatus::Aktif->value,
            $monthDate,
            $monthDate,
            DuesPaymentStatus::Aktif->value,
        ]);

        $eligible = $result !== null ? (int) $result->eligible_count : 0;
        $unpaid = $result !== null ? (int) $result->unpaid_count : 0;
        $paid = max(0, $eligible - $unpaid);
        $percentage = $eligible > 0 ? round(($paid / $eligible) * 100, 2) : 100.0;

        return [
            'eligible_households' => $eligible,
            'paid_households' => $paid,
            'paid_percentage' => $percentage,
        ];
    }
}
