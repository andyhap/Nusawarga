<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Models\InventoryLoan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnInventoryLoanRequest extends FormRequest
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
            'return_condition' => ['required', 'string', Rule::in(InventoryCondition::values())],
            'return_note' => ['nullable', 'string', 'max:500'],
            'update_item_condition' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'return_condition.required' => 'Kondisi barang saat dikembalikan wajib dipilih.',
            'return_condition.in' => 'Kondisi pengembalian tidak valid.',
            'return_note.max' => 'Catatan pengembalian maksimal 500 karakter.',
            'update_item_condition.boolean' => 'Opsi pembaruan kondisi barang tidak valid.',
        ];
    }
}
