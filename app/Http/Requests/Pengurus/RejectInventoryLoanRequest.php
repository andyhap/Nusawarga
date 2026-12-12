<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Inventaris\Models\InventoryLoan;
use Illuminate\Foundation\Http\FormRequest;

class RejectInventoryLoanRequest extends FormRequest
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
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_note.required' => 'Alasan penolakan wajib diisi.',
            'decision_note.min' => 'Alasan penolakan minimal 3 karakter.',
            'decision_note.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}
