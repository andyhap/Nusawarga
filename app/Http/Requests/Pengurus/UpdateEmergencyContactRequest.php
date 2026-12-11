<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Informasi\Enums\EmergencyContactCategory;
use App\Domain\Informasi\Models\EmergencyContact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmergencyContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contact = $this->route('emergencyContact');

        return $contact instanceof EmergencyContact && ($this->user()?->can('update', $contact) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(EmergencyContactCategory::values())],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\-\s().]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Kategori kontak wajib dipilih.',
            'category.in' => 'Kategori kontak tidak valid.',
            'name.required' => 'Nama kontak wajib diisi.',
            'name.max' => 'Nama kontak maksimal 150 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda +, -, spasi, titik, atau kurung.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
        ];
    }
}
