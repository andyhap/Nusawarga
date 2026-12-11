<?php

namespace App\Domain\Warga\Services;

use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Domain\Warga\Models\Resident;
use App\Models\User;

final class HouseholdPresenter
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    /**
     * @return array<string, mixed>
     */
    public function presentDetail(Household $household): array
    {
        return [
            'public_id' => $household->public_id,
            'kk_number' => $household->maskedKkNumber(),
            'address' => $household->address,
            'rt' => $household->rt,
            'rw' => $household->rw,
            'village' => $household->village,
            'district' => $household->district,
            'regency' => $household->regency,
            'province' => $household->province,
            'postal_code' => $household->postal_code,
            'residency_status' => $household->residency_status->value,
            'whatsapp_number' => $household->whatsapp_number,
            'registered_on' => $household->registered_on->toDateString(),
            'billing_start_month' => $household->billing_start_month->format('Y-m'),
            'status' => $household->status->value,
            'account' => $household->account !== null ? [
                'public_id' => $household->account->public_id,
                'username' => $household->account->username,
                'is_active' => $household->account->is_active,
                'has_pengurus_role' => $household->account->isPengurus(),
                'is_ketua' => $household->account->isKetua(),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentResident(Resident $resident, User $actor, bool $forPengurus): array
    {
        return [
            'public_id' => $resident->public_id,
            'nik' => $resident->maskedNik(),
            'full_name' => $resident->full_name,
            'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date->toDateString(),
            'gender' => $resident->gender->value,
            'religion' => $resident->religion->value,
            'marital_status' => $resident->marital_status->value,
            'education' => $resident->education,
            'occupation' => $resident->occupation,
            'citizenship' => $resident->citizenship->value,
            'blood_type' => $resident->blood_type->value,
            'family_relationship' => $resident->family_relationship->value,
            'father_name' => $resident->father_name,
            'mother_name' => $resident->mother_name,
            'status' => $resident->status->value,
            'status_changed_on' => $resident->status_changed_on?->toDateString(),
            'can' => [
                'update' => $forPengurus && $actor->can('update', $resident),
                'mutate' => $forPengurus && $resident->status === ResidentStatus::Aktif && $actor->can('mutate', $resident),
                'reveal_nik' => $forPengurus
                    ? $actor->can('revealNikAsPengurus', $resident)
                    : $actor->can('revealOwnNik', $resident),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentPopulationEvent(PopulationEvent $event): array
    {
        return [
            'id' => $event->id,
            'type' => $event->type->value,
            'occurred_on' => $event->occurred_on->toDateString(),
            'resident_public_id' => $event->resident->public_id,
            'resident_name' => $event->resident->full_name,
            'from_household_public_id' => $event->fromHousehold?->public_id,
            'to_household_public_id' => $event->toHousehold?->public_id,
            'note' => $event->note,
            'recorded_by_username' => $event->recordedBy->username,
            'created_at' => $event->created_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentListRow(Household $household, User $actor, bool $compactOnly): array
    {
        $row = [
            'public_id' => $household->public_id,
            'head_name' => $household->headOfFamily?->full_name,
            'address' => $household->address,
            'status' => $household->status->value,
            'can' => [
                'view_detail' => ! $compactOnly && $actor->can('viewDetail', $household),
            ],
        ];

        if ($compactOnly) {
            return $row;
        }

        return [
            ...$row,
            'kk_number' => $household->maskedKkNumber(),
            'residency_status' => $household->residency_status->value,
            'whatsapp_number' => $household->whatsapp_number,
            'active_members_count' => (int) ($household->getAttribute('active_members_count') ?? 0),
            'username' => $household->account?->username,
        ];
    }
}
