<?php

namespace App\Domain\Bansos\Actions;

use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Models\HouseholdBansos;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpsertHouseholdBansos
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Mencatat atau memperbarui status kelayakan bansos satu KK pada satu program.
     * Status ditetapkan manual oleh Sekretaris/Ketua tanpa skor otomatis.
     *
     * @param  array{
     *   status: BansosStatus|string,
     *   note?: string|null,
     *   criteria?: list<array{criterion_public_id: string, is_met: bool}>
     * }  $data
     */
    public function execute(
        Household $household,
        BansosProgram $program,
        array $data,
        User $actor,
    ): HouseholdBansos {
        return DB::transaction(function () use ($household, $program, $data, $actor): HouseholdBansos {
            $status = $data['status'] instanceof BansosStatus
                ? $data['status']
                : BansosStatus::from($data['status']);

            $note = isset($data['note']) && trim($data['note']) !== ''
                ? trim($data['note'])
                : null;

            $criteriaByPublicId = $program->criteria()->get()->keyBy('public_id');
            $submittedChecks = [];

            foreach ($data['criteria'] ?? [] as $index => $item) {
                $criterionPublicId = trim($item['criterion_public_id']);

                /** @var BansosCriterion|null $criterion */
                $criterion = $criteriaByPublicId->get($criterionPublicId);

                if ($criterion === null) {
                    throw ValidationException::withMessages([
                        "criteria.{$index}.criterion_public_id" => 'Kriteria tidak terdaftar pada program bansos ini.',
                    ]);
                }

                $submittedChecks[$criterion->id] = (bool) $item['is_met'];
            }

            /** @var HouseholdBansos|null $record */
            $record = HouseholdBansos::query()
                ->where('household_id', $household->id)
                ->where('program_id', $program->id)
                ->lockForUpdate()
                ->first();

            $isNew = $record === null;
            $before = $record?->auditSnapshot();

            if ($record === null) {
                $record = HouseholdBansos::query()->create([
                    'household_id' => $household->id,
                    'program_id' => $program->id,
                    'status' => $status,
                    'note' => $note,
                    'decided_by' => $actor->getKey(),
                    'decided_at' => Date::now(),
                ]);
            } else {
                $record->update([
                    'status' => $status,
                    'note' => $note,
                    'decided_by' => $actor->getKey(),
                    'decided_at' => Date::now(),
                ]);
            }

            if ($submittedChecks !== []) {
                $rows = [];

                foreach ($submittedChecks as $criterionId => $isMet) {
                    $rows[] = [
                        'household_bansos_id' => $record->id,
                        'criterion_id' => $criterionId,
                        'is_met' => $isMet,
                    ];
                }

                DB::table('household_bansos_criteria')->upsert(
                    $rows,
                    ['household_bansos_id', 'criterion_id'],
                    ['is_met'],
                );
            }

            $record->refresh();
            $record->load(['household:id,public_id', 'program:id,public_id,name', 'decider:id,public_id,username,household_id', 'criterionChecks.criterion']);

            $this->auditLogger->log(
                action: $isNew ? 'bansos.eligibility.created' : 'bansos.eligibility.updated',
                subject: $record,
                before: $before,
                after: $record->auditSnapshot(),
                actor: $actor,
            );

            return $record;
        });
    }
}
