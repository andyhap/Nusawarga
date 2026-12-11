<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\IdentifierMasker;
use Illuminate\Support\Facades\Date;

/**
 * Membekukan data pemohon dan KK saat pengajuan surat disetujui Ketua RT.
 * NIK dan No. KK di dalam snapshot tetap dienkripsi menggunakan `FieldEncrypter`.
 */
final class ApplicantSnapshotBuilder
{
    public function __construct(
        private readonly FieldEncrypter $encrypter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Resident $applicant, Household $household): array
    {
        return [
            'resident_public_id' => $applicant->public_id,
            'household_public_id' => $household->public_id,
            'full_name' => $applicant->full_name,
            'nik_encrypted' => $this->encrypter->encrypt($applicant->nik),
            'nik_last4' => $applicant->nik_last4,
            'kk_number_encrypted' => $this->encrypter->encrypt($household->kk_number),
            'kk_number_last4' => $household->kk_number_last4,
            'birth_place' => $applicant->birth_place,
            'birth_date' => $applicant->birth_date->toDateString(),
            'gender' => $applicant->gender->value,
            'religion' => $applicant->religion->value,
            'marital_status' => $applicant->marital_status->value,
            'education' => $applicant->education,
            'occupation' => $applicant->occupation,
            'citizenship' => $applicant->citizenship->value,
            'blood_type' => $applicant->blood_type->value,
            'family_relationship' => $applicant->family_relationship->value,
            'father_name' => $applicant->father_name,
            'mother_name' => $applicant->mother_name,
            'address' => $household->address,
            'rt' => $household->rt,
            'rw' => $household->rw,
            'village' => $household->village,
            'district' => $household->district,
            'regency' => $household->regency,
            'province' => $household->province,
            'postal_code' => $household->postal_code,
            'whatsapp_number' => $household->whatsapp_number,
            'captured_at' => Date::now('Asia/Makassar')->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{last4: string, masked: string}
     */
    public static function maskedNik(array $snapshot): array
    {
        $last4 = is_string($snapshot['nik_last4'] ?? null) ? $snapshot['nik_last4'] : '0000';

        return IdentifierMasker::fromLast4($last4);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{last4: string, masked: string}
     */
    public static function maskedKkNumber(array $snapshot): array
    {
        $last4 = is_string($snapshot['kk_number_last4'] ?? null) ? $snapshot['kk_number_last4'] : '0000';

        return IdentifierMasker::fromLast4($last4);
    }
}
