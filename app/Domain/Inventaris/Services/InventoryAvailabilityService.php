<?php

namespace App\Domain\Inventaris\Services;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class InventoryAvailabilityService
{
    /**
     * Jumlah unit yang sedang dipesan/dipinjam (status disetujui/dipinjam)
     * pada rentang tanggal [startDate, endDate] yang beririsan.
     */
    public function bookedUnits(
        InventoryItem $item,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        ?int $excludeLoanId = null,
    ): int {
        $query = InventoryLoan::query()
            ->where('item_id', $item->id)
            ->whereIn('status', InventoryLoanStatus::occupyingValues())
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString());

        if ($excludeLoanId !== null) {
            $query->where('id', '!=', $excludeLoanId);
        }

        return (int) $query->sum('quantity');
    }

    public function availableUnits(
        InventoryItem $item,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        ?int $excludeLoanId = null,
    ): int {
        $booked = $this->bookedUnits($item, $startDate, $endDate, $excludeLoanId);

        return max(0, $item->total_units - $booked);
    }

    /**
     * Hitung unit terpakai untuk sekumpulan item_id dalam satu query agregasi.
     *
     * @param  list<int>  $itemIds
     * @return array<int, int> map item_id => booked_units
     */
    public function bookedUnitsForItems(
        array $itemIds,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): array {
        if ($itemIds === []) {
            return [];
        }

        /** @var array<int, int> $result */
        $result = [];

        $rows = InventoryLoan::query()
            ->select(['item_id', DB::raw('COALESCE(SUM(quantity), 0) AS total_booked')])
            ->whereIn('item_id', $itemIds)
            ->whereIn('status', InventoryLoanStatus::occupyingValues())
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->groupBy('item_id')
            ->get();

        foreach ($rows as $row) {
            /** @var int $itemId */
            $itemId = (int) $row->getAttribute('item_id');
            /** @var int $booked */
            $booked = (int) $row->getAttribute('total_booked');
            $result[$itemId] = $booked;
        }

        return $result;
    }
}
