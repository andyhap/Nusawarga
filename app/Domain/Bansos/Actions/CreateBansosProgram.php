<?php

namespace App\Domain\Bansos\Actions;

use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateBansosProgram
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   name: string,
     *   description?: string|null,
     *   is_active?: bool,
     *   criteria?: list<array{label: string, sort_order?: int, is_active?: bool}>
     * }  $data
     */
    public function execute(array $data, User $actor): BansosProgram
    {
        return DB::transaction(function () use ($data, $actor): BansosProgram {
            $name = trim($data['name']);
            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $program = BansosProgram::query()->create([
                'name' => $name,
                'description' => $description,
                'is_active' => $data['is_active'] ?? true,
            ]);

            foreach ($data['criteria'] ?? [] as $index => $item) {
                BansosCriterion::query()->create([
                    'program_id' => $program->id,
                    'label' => trim($item['label']),
                    'sort_order' => $item['sort_order'] ?? $index,
                    'is_active' => $item['is_active'] ?? true,
                ]);
            }

            $program->load('criteria');

            $this->auditLogger->log(
                action: 'bansos.program.created',
                subject: $program,
                before: null,
                after: $program->auditSnapshot(),
                actor: $actor,
            );

            return $program;
        });
    }
}
