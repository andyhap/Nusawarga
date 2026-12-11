<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventRsvp;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpsertEventRsvp
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   attending: bool,
     *   headcount?: int|null
     * }  $data
     */
    public function execute(Event $event, array $data, User $actor): EventRsvp
    {
        if ($event->hasStarted(Date::now())) {
            throw ValidationException::withMessages([
                'attending' => 'Konfirmasi kehadiran sudah ditutup karena kegiatan telah dimulai.',
            ]);
        }

        if ($actor->household_id === null) {
            throw ValidationException::withMessages([
                'attending' => 'Akun ini belum terhubung dengan data KK.',
            ]);
        }

        $householdId = (int) $actor->household_id;
        $attending = (bool) $data['attending'];

        if ($attending) {
            $maxHeadcount = Resident::query()
                ->where('household_id', $householdId)
                ->where('status', ResidentStatus::Aktif->value)
                ->count();

            if ($maxHeadcount < 1) {
                throw ValidationException::withMessages([
                    'headcount' => 'Tidak ada anggota aktif pada KK Anda untuk konfirmasi kehadiran.',
                ]);
            }

            $headcount = (int) ($data['headcount'] ?? 0);

            if ($headcount < 1 || $headcount > $maxHeadcount) {
                throw ValidationException::withMessages([
                    'headcount' => "Jumlah orang yang hadir harus antara 1 sampai {$maxHeadcount}.",
                ]);
            }
        } else {
            $headcount = 0;
        }

        return DB::transaction(function () use ($event, $householdId, $attending, $headcount, $actor): EventRsvp {
            /** @var EventRsvp|null $existing */
            $existing = EventRsvp::query()
                ->where('event_id', $event->id)
                ->where('household_id', $householdId)
                ->lockForUpdate()
                ->first();

            $before = $existing?->auditSnapshot();

            if ($existing === null) {
                $rsvp = EventRsvp::query()->create([
                    'event_id' => $event->id,
                    'household_id' => $householdId,
                    'attending' => $attending,
                    'headcount' => $headcount,
                    'updated_by' => $actor->id,
                ]);
                $action = 'event_rsvp.created';
            } else {
                $existing->fill([
                    'attending' => $attending,
                    'headcount' => $headcount,
                    'updated_by' => $actor->id,
                ]);
                $existing->save();
                $rsvp = $existing;
                $action = 'event_rsvp.updated';
            }

            $this->auditLogger->log(
                action: $action,
                subject: $rsvp,
                before: $before,
                after: $rsvp->auditSnapshot(),
                actor: $actor,
            );

            return $rsvp;
        });
    }
}
