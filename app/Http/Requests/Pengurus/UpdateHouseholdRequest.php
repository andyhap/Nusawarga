<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Rules\UniqueHouseholdKkNumber;
use App\Domain\Warga\Rules\ValidIdentifierNumber;
use App\Domain\Warga\Rules\ValidWhatsAppNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHouseholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            && ($this->user()?->can('update', $household) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $household = $this->route('household');
        $ignoreId = $household instanceof Household ? $household->getKey() : null;

        return [
            'kk_number' => [
                'nullable',
                'string',
                new ValidIdentifierNumber('No. KK'),
                new UniqueHouseholdKkNumber($ignoreId),
            ],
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
            'status' => ['nullable', 'string', Rule::in(HouseholdStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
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
            'status.in' => 'Status KK tidak valid.',
        ];
    }
}
