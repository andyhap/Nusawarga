<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Inventaris\Services\InventoryAvailabilityService;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RequestInventoryLoan
{
    public function __construct(
        private readonly InventoryAvailabilityService $availabilityService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryItem $item,
        int $quantity,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        string $purpose,
        User $actor,
    ): InventoryLoan {
        if ($actor->household_id === null) {
            throw ValidationException::withMessages([
                'item_public_id' => 'Akun belum terhubung dengan Kartu Keluarga.',
            ]);
        }

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }

        return DB::transaction(function () use ($item, $quantity, $startDate, $endDate, $purpose, $actor): InventoryLoan {
            /** @var InventoryItem $lockedItem */
            $lockedItem = InventoryItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedItem->is_active) {
                throw ValidationException::withMessages([
                    'item_public_id' => 'Barang inventaris sedang tidak aktif dan tidak dapat dipinjam.',
                ]);
            }

            $available = $this->availabilityService->availableUnits($lockedItem, $startDate, $endDate);

            if ($quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => "Unit tersedia pada rentang tanggal tersebut hanya {$available} dari {$lockedItem->total_units} unit.",
                ]);
            }

            $loan = InventoryLoan::query()->create([
                'item_id' => $lockedItem->id,
                'household_id' => $actor->household_id,
                'requested_by' => $actor->id,
                'quantity' => $quantity,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'purpose' => trim($purpose),
                'status' => InventoryLoanStatus::Diajukan->value,
            ]);

            $this->auditLogger->log(
                action: 'inventory_loan.requested',
                subject: $loan,
                before: null,
                after: $loan->auditSnapshot(),
                actor: $actor,
            );

            return $loan;
        });
    }
}
