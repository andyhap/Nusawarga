<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateDuesType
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
    public function execute(array $data, User $actor): DuesType
    {
        return DB::transaction(function () use ($data, $actor): DuesType {
            $name = trim($data['name']);
            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $duesType = DuesType::query()->create([
                'name' => $name,
                'description' => $description,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLogger->log(
                action: 'dues_type.created',
                subject: $duesType,
                before: null,
                after: $duesType->auditSnapshot(),
                actor: $actor,
            );

            return $duesType;
        });
    }
}
