<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Akun\Rules\UsernameFormat;
use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Rules\UniqueHouseholdKkNumber;
use App\Domain\Warga\Rules\UniqueResidentNik;
use App\Domain\Warga\Rules\ValidIdentifierNumber;
use App\Domain\Warga\Rules\ValidWhatsAppNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreHouseholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Household::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username');

        if (is_string($username)) {
            $this->merge([
                'username' => Str::lower(trim($username)),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'kk_number' => ['required', 'string', new ValidIdentifierNumber('No. KK'), new UniqueHouseholdKkNumber],
            'address' => ['required', 'string', 'max:500'],
            'rt' => ['required', 'string', 'max:3'],
            'rw' => ['required', 'string', 'max:3'],
            'village' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'regency' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'residency_status' => ['required', 'string', Rule::in(ResidencyStatus::values())],
            'whatsapp_number' => ['nullable', 'string', 'max:20', new ValidWhatsAppNumber],
            'registered_on' => ['required', 'date'],
            'billing_start_month' => ['nullable', 'date'],

            'username' => [
                'required',
                'string',
                new UsernameFormat,
                Rule::unique('users', 'username'),
            ],

            'head.nik' => ['required', 'string', new ValidIdentifierNumber('NIK'), new UniqueResidentNik],
            'head.full_name' => ['required', 'string', 'max:150'],
            'head.birth_place' => ['required', 'string', 'max:100'],
            'head.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'head.gender' => ['required', 'string', Rule::in(Gender::values())],
            'head.religion' => ['required', 'string', Rule::in(Religion::values())],
            'head.marital_status' => ['required', 'string', Rule::in(MaritalStatus::values())],
            'head.education' => ['required', 'string', 'max:50'],
            'head.occupation' => ['required', 'string', 'max:100'],
            'head.citizenship' => ['required', 'string', Rule::in(Citizenship::values())],
            'head.blood_type' => ['required', 'string', Rule::in(BloodType::values())],
            'head.father_name' => ['required', 'string', 'max:150'],
            'head.mother_name' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kk_number.required' => 'No. KK wajib diisi.',
            'address.required' => 'Alamat wajib diisi.',
            'rt.required' => 'RT wajib diisi.',
            'rw.required' => 'RW wajib diisi.',
            'village.required' => 'Kelurahan/desa wajib diisi.',
            'district.required' => 'Kecamatan wajib diisi.',
            'regency.required' => 'Kabupaten/kota wajib diisi.',
            'province.required' => 'Provinsi wajib diisi.',
            'residency_status.required' => 'Status domisili wajib dipilih.',
            'residency_status.in' => 'Status domisili tidak valid.',
            'registered_on.required' => 'Tanggal terdaftar wajib diisi.',
            'registered_on.date' => 'Tanggal terdaftar tidak valid.',
            'username.required' => 'Username akun KK wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'head.nik.required' => 'NIK kepala keluarga wajib diisi.',
            'head.full_name.required' => 'Nama lengkap kepala keluarga wajib diisi.',
            'head.birth_place.required' => 'Tempat lahir wajib diisi.',
            'head.birth_date.required' => 'Tanggal lahir wajib diisi.',
            'head.birth_date.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'head.gender.required' => 'Jenis kelamin wajib dipilih.',
            'head.gender.in' => 'Jenis kelamin tidak valid.',
            'head.religion.required' => 'Agama wajib dipilih.',
            'head.religion.in' => 'Agama tidak valid.',
            'head.marital_status.required' => 'Status perkawinan wajib dipilih.',
            'head.marital_status.in' => 'Status perkawinan tidak valid.',
            'head.education.required' => 'Pendidikan wajib diisi.',
            'head.occupation.required' => 'Pekerjaan wajib diisi.',
            'head.citizenship.required' => 'Kewarganegaraan wajib dipilih.',
            'head.citizenship.in' => 'Kewarganegaraan tidak valid.',
            'head.blood_type.required' => 'Golongan darah wajib dipilih.',
            'head.blood_type.in' => 'Golongan darah tidak valid.',
            'head.father_name.required' => 'Nama ayah wajib diisi.',
            'head.mother_name.required' => 'Nama ibu wajib diisi.',
        ];
    }
}
