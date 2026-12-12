<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Models\Household;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBillingStartMonthRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            && ($this->user()?->can('updateBillingStart', $household) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_start_month' => ['required', 'string', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'billing_start_month.required' => 'Bulan mulai tagihan wajib diisi.',
            'billing_start_month.date_format' => 'Format bulan mulai tagihan harus YYYY-MM.',
        ];
    }
}
