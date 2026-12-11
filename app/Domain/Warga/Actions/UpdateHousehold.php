<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Services\WhatsAppNumberNormalizer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class UpdateHousehold
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Household $household,
        array $data,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): Household {
        return DB::transaction(function () use ($household, $data, $actor, $actorLabel): Household {
            $before = $household->auditSnapshot();

            $updates = [
                'address' => trim((string) $data['address']),
                'rt' => trim((string) $data['rt']),
                'rw' => trim((string) $data['rw']),
                'village' => trim((string) $data['village']),
                'district' => trim((string) $data['district']),
                'regency' => trim((string) $data['regency']),
                'province' => trim((string) $data['province']),
                'postal_code' => isset($data['postal_code']) && trim((string) $data['postal_code']) !== ''
                    ? trim((string) $data['postal_code'])
                    : null,
                'residency_status' => $data['residency_status'],
                'whatsapp_number' => WhatsAppNumberNormalizer::normalize(
                    isset($data['whatsapp_number']) ? (string) $data['whatsapp_number'] : null,
                ),
                'registered_on' => CarbonImmutable::parse((string) $data['registered_on']),
            ];

            if (isset($data['kk_number']) && is_string($data['kk_number']) && trim($data['kk_number']) !== '') {
                $updates['kk_number'] = $data['kk_number'];
            }

            if (isset($data['status']) && is_string($data['status']) && $data['status'] !== '') {
                $updates['status'] = HouseholdStatus::from($data['status']);
            }

            $household->fill($updates);
            $household->save();

            $after = $household->auditSnapshot();

            $this->auditLogger->log(
                action: 'household.updated',
                subject: $household,
                before: $before,
                after: $after,
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return $household;
        });
    }
}
