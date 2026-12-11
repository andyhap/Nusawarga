<?php

namespace App\Http\Requests\Pengurus;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-document-settings') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'letter_number_format' => ['required', 'string', 'max:60'],
            'rt_name' => ['required', 'string', 'max:60'],
            'rw_name' => ['required', 'string', 'max:60'],
            'kelurahan_name' => ['required', 'string', 'max:100'],
            'kecamatan_name' => ['required', 'string', 'max:100'],
            'kabupaten_name' => ['required', 'string', 'max:100'],
            'letterhead_address' => ['required', 'string', 'max:255'],
            'pickup_instructions' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'letter_number_format.required' => 'Format nomor surat wajib diisi.',
            'letter_number_format.max' => 'Format nomor surat maksimal 60 karakter.',
            'rt_name.required' => 'Nama RT wajib diisi.',
            'rw_name.required' => 'Nama RW wajib diisi.',
            'kelurahan_name.required' => 'Nama desa/kelurahan wajib diisi.',
            'kecamatan_name.required' => 'Nama kecamatan wajib diisi.',
            'kabupaten_name.required' => 'Nama kabupaten/kota wajib diisi.',
            'letterhead_address.required' => 'Alamat kop surat wajib diisi.',
            'pickup_instructions.required' => 'Instruksi pengambilan surat wajib diisi.',
            'pickup_instructions.max' => 'Instruksi pengambilan surat maksimal 500 karakter.',
        ];
    }
}
