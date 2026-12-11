<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Models\DuesRate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDuesRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DuesRate::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dues_type_public_id' => ['required', 'string', 'size:26', Rule::exists('dues_types', 'public_id')],
            'amount' => ['required', 'integer', 'min:1'],
            'effective_from' => ['required', 'string', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dues_type_public_id.required' => 'Jenis iuran wajib dipilih.',
            'dues_type_public_id.size' => 'Jenis iuran tidak valid.',
            'dues_type_public_id.exists' => 'Jenis iuran tidak ditemukan.',
            'amount.required' => 'Nominal tarif wajib diisi.',
            'amount.integer' => 'Nominal tarif harus berupa angka bulat rupiah.',
            'amount.min' => 'Nominal tarif harus lebih dari Rp 0.',
            'effective_from.required' => 'Bulan mulai berlaku wajib diisi.',
            'effective_from.date_format' => 'Format bulan mulai berlaku harus YYYY-MM.',
        ];
    }
}
