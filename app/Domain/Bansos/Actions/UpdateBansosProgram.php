<?php

namespace App\Domain\Bansos\Actions;

use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateBansosProgram
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   name: string,
     *   description?: string|null,
     *   is_active: bool,
     *   criteria?: list<array{public_id?: string|null, label: string, sort_order?: int, is_active?: bool}>|null
     * }  $data
     */
    public function execute(BansosProgram $program, array $data, User $actor): BansosProgram
    {
        return DB::transaction(function () use ($program, $data, $actor): BansosProgram {
            $before = $program->auditSnapshot();

            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $program->update([
                'name' => trim($data['name']),
                'description' => $description,
                'is_active' => $data['is_active'],
            ]);

            if (array_key_exists('criteria', $data) && is_array($data['criteria'])) {
                $existingByPublicId = $program->criteria()->get()->keyBy('public_id');
                $seenPublicIds = [];

                foreach ($data['criteria'] as $index => $item) {
                    $publicId = isset($item['public_id']) && trim($item['public_id']) !== ''
                        ? trim($item['public_id'])
                        : null;

                    $label = trim($item['label']);
                    $sortOrder = $item['sort_order'] ?? $index;
                    $isActive = $item['is_active'] ?? true;

                    if ($publicId !== null) {
                        /** @var BansosCriterion|null $criterion */
                        $criterion = $existingByPublicId->get($publicId);

                        if ($criterion === null) {
                            throw ValidationException::withMessages([
                                "criteria.{$index}.public_id" => 'Kriteria tidak ditemukan pada program ini.',
                            ]);
                        }

                        $criterion->update([
                            'label' => $label,
                            'sort_order' => $sortOrder,
                            'is_active' => $isActive,
                        ]);

                        $seenPublicIds[] = $publicId;
                    } else {
                        $created = BansosCriterion::query()->create([
                            'program_id' => $program->id,
                            'label' => $label,
                            'sort_order' => $sortOrder,
                            'is_active' => $isActive,
                        ]);

                        $seenPublicIds[] = $created->public_id;
                    }
                }

                // Kriteria lama yang tidak dikirim ulang dinonaktifkan agar riwayat penilaian tetap utuh.
                foreach ($existingByPublicId as $existingPublicId => $existingCriterion) {
                    if (! in_array($existingPublicId, $seenPublicIds, true) && $existingCriterion->is_active) {
                        $existingCriterion->update(['is_active' => false]);
                    }
                }
            }

            $program->refresh();
            $program->load('criteria');

            $this->auditLogger->log(
                action: 'bansos.program.updated',
                subject: $program,
                before: $before,
                after: $program->auditSnapshot(),
                actor: $actor,
            );

            return $program;
        });
    }
}
