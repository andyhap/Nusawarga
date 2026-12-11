<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Models\DuesRate;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDuesRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $duesRate = $this->route('duesRate');

        return $duesRate instanceof DuesRate
            && ($this->user()?->can('update', $duesRate) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
            'amount.required' => 'Nominal tarif wajib diisi.',
            'amount.integer' => 'Nominal tarif harus berupa angka bulat rupiah.',
            'amount.min' => 'Nominal tarif harus lebih dari Rp 0.',
            'effective_from.required' => 'Bulan mulai berlaku wajib diisi.',
            'effective_from.date_format' => 'Format bulan mulai berlaku harus YYYY-MM.',
        ];
    }
}
