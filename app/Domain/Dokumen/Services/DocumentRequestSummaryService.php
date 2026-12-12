<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Models\User;

final class DocumentRequestSummaryService
{
    /**
     * @return list<string>
     */
    public static function actionableStatusesFor(User $user): array
    {
        $statuses = [];

        if ($user->isSekretaris()) {
            $statuses[] = DocumentRequestStatus::Diajukan->value;
            $statuses[] = DocumentRequestStatus::Disetujui->value;
            $statuses[] = DocumentRequestStatus::Dicetak->value;
        }

        if ($user->isKetua()) {
            $statuses[] = DocumentRequestStatus::Diverifikasi->value;
        }

        return array_values(array_unique($statuses));
    }

    /**
     * Ringkasan jumlah pengajuan surat per status (dipakai antrian pengurus & dashboard Ketua).
     *
     * @return array<string, int>
     */
    public function statusCountsFor(User $actor): array
    {
        $actionableStatuses = self::actionableStatusesFor($actor);

        $rawCounts = DocumentRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();

        $statusCounts = [
            'perlu_tindakan' => 0,
            'semua' => array_sum($rawCounts),
        ];

        foreach (DocumentRequestStatus::values() as $statusValue) {
            $count = $rawCounts[$statusValue] ?? 0;
            $statusCounts[$statusValue] = $count;

            if (in_array($statusValue, $actionableStatuses, true)) {
                $statusCounts['perlu_tindakan'] += $count;
            }
        }

        return $statusCounts;
    }
}
