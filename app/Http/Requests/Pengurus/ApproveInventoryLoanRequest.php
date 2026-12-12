<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Inventaris\Models\InventoryLoan;
use Illuminate\Foundation\Http\FormRequest;

class ApproveInventoryLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $loan = $this->route('inventoryLoan');

        return $user !== null
            && $loan instanceof InventoryLoan
            && $user->can('decide', $loan);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_note.max' => 'Catatan keputusan maksimal 500 karakter.',
        ];
    }
}
