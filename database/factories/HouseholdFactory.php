<?php

namespace Database\Factories;

use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Household>
 */
class HouseholdFactory extends Factory
{
    protected $model = Household::class;

    private static int $sequence = 1000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $seq = ++self::$sequence;
        $kkNumber = '640801'.str_pad((string) $seq, 10, '0', STR_PAD_LEFT);
        $registeredOn = CarbonImmutable::parse('2026-01-15');

        return [
            'kk_number' => $kkNumber,
            'address' => 'Jl. Contoh RT 66 No. '.($seq % 200 + 1),
            'rt' => '066',
            'rw' => '001',
            'village' => 'Sangatta Utara',
            'district' => 'Sangatta Utara',
            'regency' => 'Kutai Timur',
            'province' => 'Kalimantan Timur',
            'postal_code' => '75611',
            'residency_status' => ResidencyStatus::Tetap,
            'whatsapp_number' => '62812'.str_pad((string) ($seq % 100000000), 8, '0', STR_PAD_LEFT),
            'registered_on' => $registeredOn,
            'billing_start_month' => $registeredOn->startOfMonth(),
            'status' => HouseholdStatus::Aktif,
        ];
    }

    public function pendatang(): static
    {
        return $this->state(fn (): array => [
            'residency_status' => ResidencyStatus::Pendatang,
        ]);
    }

    public function pindah(): static
    {
        return $this->state(fn (): array => [
            'status' => HouseholdStatus::Pindah,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (): array => [
            'status' => HouseholdStatus::Nonaktif,
        ]);
    }
}
