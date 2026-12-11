<?php

namespace App\Domain\Warga\Services;

use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Models\User;

final class DataChangeRequestPresenter
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    /**
     * @return array<string, mixed>
     */
    public function presentForWarga(DataChangeRequest $request): array
    {
        $fields = array_keys($request->changes);

        return [
            'public_id' => $request->public_id,
            'scope' => $request->resident_id === null ? 'household' : 'resident',
            'resident_public_id' => $request->resident?->public_id,
            'resident_name' => $request->resident?->full_name,
            'changes' => $request->changes,
            'current_values' => DataChangeFieldAllowlist::currentValues(
                $request->household,
                $request->resident,
                $fields,
            ),
            'note' => $request->note,
            'status' => $request->status->value,
            'review_note' => $request->review_note,
            'reviewed_at' => $request->reviewed_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            'created_at' => $request->created_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentForPengurus(DataChangeRequest $request, User $actor): array
    {
        $fields = array_keys($request->changes);
        $isOwnHousehold = $actor->household_id !== null && $request->household_id === $actor->household_id;

        return [
            'public_id' => $request->public_id,
            'scope' => $request->resident_id === null ? 'household' : 'resident',
            'household_public_id' => $request->household->public_id,
            'household_head_name' => $request->household->headOfFamily?->full_name,
            'household_address' => $request->household->address,
            'resident_public_id' => $request->resident?->public_id,
            'resident_name' => $request->resident?->full_name,
            'requested_by_username' => $request->requestedBy->username,
            'changes' => $request->changes,
            'current_values' => DataChangeFieldAllowlist::currentValues(
                $request->household,
                $request->resident,
                $fields,
            ),
            'note' => $request->note,
            'status' => $request->status->value,
            'reviewed_by_username' => $request->reviewedBy?->username,
            'reviewed_at' => $request->reviewed_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            'review_note' => $request->review_note,
            'created_at' => $request->created_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
            'is_own_household' => $isOwnHousehold,
            'can' => [
                'decide' => $request->status === DataChangeRequestStatus::Menunggu
                    && $actor->can('decide', $request),
            ],
        ];
    }
}
