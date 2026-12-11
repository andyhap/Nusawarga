<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Models\DuesType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDuesTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $duesType = $this->route('duesType');

        return $duesType instanceof DuesType
            && ($this->user()?->can('update', $duesType) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DuesType|null $duesType */
        $duesType = $this->route('duesType');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('dues_types', 'name')->ignore($duesType?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis iuran wajib diisi.',
            'name.max' => 'Nama jenis iuran maksimal 120 karakter.',
            'name.unique' => 'Nama jenis iuran sudah terdaftar.',
            'description.max' => 'Keterangan jenis iuran maksimal 1000 karakter.',
        ];
    }
}
