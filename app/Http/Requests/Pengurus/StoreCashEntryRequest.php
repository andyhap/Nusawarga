<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Models\CashEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CashEntry::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isReversal = filled($this->input('reverses_entry_public_id'));

        return [
            'entry_date' => ['required', 'string', 'date_format:Y-m-d'],
            'reverses_entry_public_id' => ['nullable', 'string', 'size:26', Rule::exists('cash_entries', 'public_id')],
            'direction' => [Rule::requiredIf(! $isReversal), 'nullable', 'string', Rule::in(CashDirection::values())],
            'amount' => [Rule::requiredIf(! $isReversal), 'nullable', 'integer', 'min:1'],
            'dues_type_public_id' => ['nullable', 'string', 'size:26', Rule::exists('dues_types', 'public_id')],
            'category_public_id' => [Rule::requiredIf(! $isReversal), 'nullable', 'string', 'size:26', Rule::exists('cash_categories', 'public_id')],
            'description' => ['required', 'string', 'max:500'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entry_date.required' => 'Tanggal transaksi wajib diisi.',
            'entry_date.date_format' => 'Format tanggal transaksi harus YYYY-MM-DD.',
            'reverses_entry_public_id.exists' => 'Entri kas yang akan dibalik tidak ditemukan.',
            'direction.required' => 'Arah transaksi (masuk/keluar) wajib dipilih.',
            'direction.in' => 'Arah transaksi harus masuk atau keluar.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.integer' => 'Nominal transaksi harus berupa angka bulat rupiah.',
            'amount.min' => 'Nominal transaksi harus lebih dari Rp 0.',
            'dues_type_public_id.exists' => 'Pos kas tidak ditemukan.',
            'category_public_id.required' => 'Kategori transaksi wajib dipilih.',
            'category_public_id.exists' => 'Kategori transaksi tidak ditemukan.',
            'description.required' => 'Keterangan transaksi wajib diisi.',
            'description.max' => 'Keterangan transaksi maksimal 500 karakter.',
            'receipt.mimes' => 'Bukti nota harus berupa JPG, PNG, atau PDF.',
            'receipt.max' => 'Ukuran bukti nota maksimal 2 MB.',
        ];
    }
}
