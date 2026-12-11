<?php

namespace Database\Factories;

use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resident>
 */
class ResidentFactory extends Factory
{
    protected $model = Resident::class;

    private static int $sequence = 5000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $seq = ++self::$sequence;
        $nik = '640802'.str_pad((string) $seq, 10, '0', STR_PAD_LEFT);

        return [
            'household_id' => Household::factory(),
            'nik' => $nik,
            'full_name' => 'Warga Contoh '.$seq,
            'birth_place' => 'Sangatta',
            'birth_date' => '1990-05-10',
            'gender' => Gender::LakiLaki,
            'religion' => Religion::Islam,
            'marital_status' => MaritalStatus::Kawin,
            'education' => 'SLTA/Sederajat',
            'occupation' => 'Karyawan Swasta',
            'citizenship' => Citizenship::Wni,
            'blood_type' => BloodType::O,
            'family_relationship' => FamilyRelationship::Anak,
            'father_name' => 'Ayah Contoh '.$seq,
            'mother_name' => 'Ibu Contoh '.$seq,
            'status' => ResidentStatus::Aktif,
            'status_changed_on' => null,
        ];
    }

    public function kepalaKeluarga(): static
    {
        return $this->state(fn (): array => [
            'family_relationship' => FamilyRelationship::KepalaKeluarga,
            'status' => ResidentStatus::Aktif,
        ]);
    }

    public function istri(): static
    {
        return $this->state(fn (): array => [
            'gender' => Gender::Perempuan,
            'family_relationship' => FamilyRelationship::Istri,
        ]);
    }

    public function pindah(): static
    {
        return $this->state(fn (): array => [
            'status' => ResidentStatus::Pindah,
            'status_changed_on' => '2026-06-01',
        ]);
    }

    public function meninggal(): static
    {
        return $this->state(fn (): array => [
            'status' => ResidentStatus::Meninggal,
            'status_changed_on' => '2026-06-01',
        ]);
    }
}
