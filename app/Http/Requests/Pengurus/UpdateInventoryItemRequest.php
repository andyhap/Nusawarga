<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $item = $this->route('inventoryItem');

        return $user !== null
            && $item instanceof InventoryItem
            && $user->can('update', $item);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'total_units' => ['required', 'integer', 'min:1', 'max:10000'],
            'condition' => ['required', 'string', Rule::in(InventoryCondition::values())],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama barang wajib diisi.',
            'name.min' => 'Nama barang minimal 2 karakter.',
            'name.max' => 'Nama barang maksimal 150 karakter.',
            'description.max' => 'Deskripsi barang maksimal 1000 karakter.',
            'total_units.required' => 'Jumlah unit wajib diisi.',
            'total_units.integer' => 'Jumlah unit harus berupa angka bulat.',
            'total_units.min' => 'Jumlah unit minimal 1.',
            'total_units.max' => 'Jumlah unit maksimal 10000.',
            'condition.required' => 'Kondisi barang wajib dipilih.',
            'condition.in' => 'Kondisi barang tidak valid.',
            'is_active.required' => 'Status aktif wajib diisi.',
            'is_active.boolean' => 'Status aktif harus berupa ya atau tidak.',
        ];
    }
}
