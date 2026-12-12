<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateInventoryItem
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        InventoryItem $item,
        string $name,
        ?string $description,
        int $totalUnits,
        InventoryCondition $condition,
        bool $isActive,
        User $actor,
    ): InventoryItem {
        $trimmedDescription = $description !== null ? trim($description) : null;

        return DB::transaction(function () use ($item, $name, $trimmedDescription, $totalUnits, $condition, $isActive, $actor): InventoryItem {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $locked->auditSnapshot();

            $locked->update([
                'name' => trim($name),
                'description' => $trimmedDescription !== '' ? $trimmedDescription : null,
                'total_units' => $totalUnits,
                'condition' => $condition->value,
                'is_active' => $isActive,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'inventory_item.updated',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
