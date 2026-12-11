<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Rules\UniqueResidentNik;
use App\Domain\Warga\Rules\ValidIdentifierNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHouseholdMutationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            && ($this->user()?->can('mutate', $household) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in([
                PopulationEventType::Lahir->value,
                PopulationEventType::PindahMasuk->value,
            ])],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],

            'nik' => ['required', 'string', new ValidIdentifierNumber('NIK'), new UniqueResidentNik],
            'full_name' => ['required', 'string', 'max:150'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'string', Rule::in(Gender::values())],
            'religion' => ['required', 'string', Rule::in(Religion::values())],
            'marital_status' => ['required', 'string', Rule::in(MaritalStatus::values())],
            'education' => ['required', 'string', 'max:50'],
            'occupation' => ['required', 'string', 'max:100'],
            'citizenship' => ['required', 'string', Rule::in(Citizenship::values())],
            'blood_type' => ['required', 'string', Rule::in(BloodType::values())],
            'family_relationship' => ['required', 'string', Rule::in(FamilyRelationship::values())],
            'father_name' => ['required', 'string', 'max:150'],
            'mother_name' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis mutasi wajib dipilih.',
            'type.in' => 'Jenis mutasi tidak valid untuk penambahan anggota.',
            'occurred_on.required' => 'Tanggal peristiwa wajib diisi.',
            'occurred_on.before_or_equal' => 'Tanggal peristiwa tidak boleh di masa depan.',
            'nik.required' => 'NIK wajib diisi.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'religion.required' => 'Agama wajib dipilih.',
            'marital_status.required' => 'Status perkawinan wajib dipilih.',
            'education.required' => 'Pendidikan wajib diisi.',
            'occupation.required' => 'Pekerjaan wajib diisi.',
            'citizenship.required' => 'Kewarganegaraan wajib dipilih.',
            'blood_type.required' => 'Golongan darah wajib dipilih.',
            'family_relationship.required' => 'Hubungan dalam keluarga wajib dipilih.',
            'father_name.required' => 'Nama ayah wajib diisi.',
            'mother_name.required' => 'Nama ibu wajib diisi.',
        ];
    }
}
