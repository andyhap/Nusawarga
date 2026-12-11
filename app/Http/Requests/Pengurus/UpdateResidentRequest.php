<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Rules\UniqueResidentNik;
use App\Domain\Warga\Rules\ValidIdentifierNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resident = $this->route('resident');

        return $resident instanceof Resident
            && ($this->user()?->can('update', $resident) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $resident = $this->route('resident');
        $ignoreId = $resident instanceof Resident ? $resident->getKey() : null;

        return [
            'nik' => [
                'nullable',
                'string',
                new ValidIdentifierNumber('NIK'),
                new UniqueResidentNik($ignoreId),
            ],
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
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'religion.required' => 'Agama wajib dipilih.',
            'religion.in' => 'Agama tidak valid.',
            'marital_status.required' => 'Status perkawinan wajib dipilih.',
            'marital_status.in' => 'Status perkawinan tidak valid.',
            'education.required' => 'Pendidikan wajib diisi.',
            'occupation.required' => 'Pekerjaan wajib diisi.',
            'citizenship.required' => 'Kewarganegaraan wajib dipilih.',
            'citizenship.in' => 'Kewarganegaraan tidak valid.',
            'blood_type.required' => 'Golongan darah wajib dipilih.',
            'blood_type.in' => 'Golongan darah tidak valid.',
            'family_relationship.required' => 'Hubungan dalam keluarga wajib dipilih.',
            'family_relationship.in' => 'Hubungan dalam keluarga tidak valid.',
            'father_name.required' => 'Nama ayah wajib diisi.',
            'mother_name.required' => 'Nama ibu wajib diisi.',
        ];
    }
}
