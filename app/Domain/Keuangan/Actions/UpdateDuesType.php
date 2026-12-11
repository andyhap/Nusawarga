<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateDuesType
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   name: string,
     *   description?: string|null,
     *   is_active?: bool
     * }  $data
     */
    public function execute(DuesType $duesType, array $data, User $actor): DuesType
    {
        return DB::transaction(function () use ($duesType, $data, $actor): DuesType {
            /** @var DuesType $locked */
            $locked = DuesType::query()
                ->whereKey($duesType->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $locked->auditSnapshot();

            $description = array_key_exists('description', $data)
                ? (is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null)
                : $locked->description;

            $locked->update([
                'name' => trim($data['name']),
                'description' => $description,
                'is_active' => $data['is_active'] ?? $locked->is_active,
            ]);

            $locked->refresh();

            $this->auditLogger->log(
                action: 'dues_type.updated',
                subject: $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                actor: $actor,
            );

            return $locked;
        });
    }
}
