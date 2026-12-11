<?php

namespace App\Domain\Informasi\Services;

use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * Menghitung statistik agregat penduduk langsung dari basis data warga (FR-INF-05).
 *
 * Sel dengan jumlah 1 atau 2 selalu disupresi menjadi "<3" (count = null) untuk
 * mencegah re-identifikasi warga. Tidak pernah mengembalikan daftar nama.
 */
final class PopulationStatisticsService
{
    public const int SUPPRESSION_THRESHOLD = 3;

    /**
     * @return array{
     *   generated_at: string,
     *   suppression_threshold: int,
     *   total_households: array{count: int|null, display: string, is_suppressed: bool},
     *   total_residents: array{count: int|null, display: string, is_suppressed: bool},
     *   gender: list<array{key: string, label: string, count: int|null, display: string, is_suppressed: bool}>,
     *   age_groups: list<array{key: string, label: string, count: int|null, display: string, is_suppressed: bool}>,
     *   residency: list<array{key: string, label: string, count: int|null, display: string, is_suppressed: bool}>
     * }
     */
    public function compute(?CarbonImmutable $asOf = null): array
    {
        $now = ($asOf ?? Date::now())->setTimezone('Asia/Makassar');
        $today = $now->startOfDay();

        $totalHouseholds = Household::query()
            ->where('status', HouseholdStatus::Aktif->value)
            ->count();

        $residents = Resident::query()
            ->select(['residents.gender', 'residents.birth_date', 'households.residency_status'])
            ->join('households', 'households.id', '=', 'residents.household_id')
            ->where('residents.status', ResidentStatus::Aktif->value)
            ->get();

        $totalResidents = $residents->count();

        $genderCounts = [
            Gender::LakiLaki->value => 0,
            Gender::Perempuan->value => 0,
        ];

        $ageGroupCounts = [
            '0-5' => 0,
            '6-11' => 0,
            '12-17' => 0,
            '18-25' => 0,
            '26-40' => 0,
            '41-59' => 0,
            '60+' => 0,
        ];

        $residencyCounts = [
            ResidencyStatus::Tetap->value => 0,
            ResidencyStatus::Pendatang->value => 0,
        ];

        foreach ($residents as $resident) {
            $genderValue = $resident->gender->value;
            if (array_key_exists($genderValue, $genderCounts)) {
                $genderCounts[$genderValue]++;
            }

            $age = max(0, (int) $resident->birth_date->diffInYears($today, false));
            $bucket = $this->resolveAgeBucket($age);
            $ageGroupCounts[$bucket]++;

            $residencyValue = (string) $resident->getAttribute('residency_status');
            if (array_key_exists($residencyValue, $residencyCounts)) {
                $residencyCounts[$residencyValue]++;
            }
        }

        return [
            'generated_at' => $now->toIso8601String(),
            'suppression_threshold' => self::SUPPRESSION_THRESHOLD,
            'total_households' => $this->formatCell($totalHouseholds),
            'total_residents' => $this->formatCell($totalResidents),
            'gender' => [
                $this->formatBucket(Gender::LakiLaki->value, 'Laki-laki', $genderCounts[Gender::LakiLaki->value]),
                $this->formatBucket(Gender::Perempuan->value, 'Perempuan', $genderCounts[Gender::Perempuan->value]),
            ],
            'age_groups' => [
                $this->formatBucket('0-5', '0–5 tahun (Balita)', $ageGroupCounts['0-5']),
                $this->formatBucket('6-11', '6–11 tahun (Anak)', $ageGroupCounts['6-11']),
                $this->formatBucket('12-17', '12–17 tahun (Remaja)', $ageGroupCounts['12-17']),
                $this->formatBucket('18-25', '18–25 tahun (Pemuda)', $ageGroupCounts['18-25']),
                $this->formatBucket('26-40', '26–40 tahun (Dewasa Muda)', $ageGroupCounts['26-40']),
                $this->formatBucket('41-59', '41–59 tahun (Dewasa)', $ageGroupCounts['41-59']),
                $this->formatBucket('60+', '≥ 60 tahun (Lansia)', $ageGroupCounts['60+']),
            ],
            'residency' => [
                $this->formatBucket(ResidencyStatus::Tetap->value, 'Warga Tetap', $residencyCounts[ResidencyStatus::Tetap->value]),
                $this->formatBucket(ResidencyStatus::Pendatang->value, 'Warga Pendatang', $residencyCounts[ResidencyStatus::Pendatang->value]),
            ],
        ];
    }

    /**
     * @return array{count: int|null, display: string, is_suppressed: bool}
     */
    private function formatCell(int $count): array
    {
        if ($count > 0 && $count < self::SUPPRESSION_THRESHOLD) {
            return [
                'count' => null,
                'display' => '<3',
                'is_suppressed' => true,
            ];
        }

        return [
            'count' => $count,
            'display' => (string) $count,
            'is_suppressed' => false,
        ];
    }

    /**
     * @return array{key: string, label: string, count: int|null, display: string, is_suppressed: bool}
     */
    private function formatBucket(string $key, string $label, int $count): array
    {
        return [
            'key' => $key,
            'label' => $label,
            ...$this->formatCell($count),
        ];
    }

    private function resolveAgeBucket(int $age): string
    {
        return match (true) {
            $age <= 5 => '0-5',
            $age <= 11 => '6-11',
            $age <= 17 => '12-17',
            $age <= 25 => '18-25',
            $age <= 40 => '26-40',
            $age <= 59 => '41-59',
            default => '60+',
        };
    }
}
