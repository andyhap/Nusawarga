<?php

namespace App\Domain\Inventaris\Actions;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateInventoryItem
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        string $name,
        ?string $description,
        int $totalUnits,
        InventoryCondition $condition,
        bool $isActive,
        User $actor,
    ): InventoryItem {
        $trimmedDescription = $description !== null ? trim($description) : null;

        return DB::transaction(function () use ($name, $trimmedDescription, $totalUnits, $condition, $isActive, $actor): InventoryItem {
            $item = InventoryItem::query()->create([
                'name' => trim($name),
                'description' => $trimmedDescription !== '' ? $trimmedDescription : null,
                'total_units' => $totalUnits,
                'condition' => $condition->value,
                'is_active' => $isActive,
            ]);

            $this->auditLogger->log(
                action: 'inventory_item.created',
                subject: $item,
                before: null,
                after: $item->auditSnapshot(),
                actor: $actor,
            );

            return $item;
        });
    }
}
