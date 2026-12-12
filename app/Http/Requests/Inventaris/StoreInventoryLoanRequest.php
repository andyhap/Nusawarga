<?php

namespace App\Http\Requests\Inventaris;

use App\Domain\Inventaris\Models\InventoryLoan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', InventoryLoan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $today = CarbonImmutable::now('Asia/Makassar')->toDateString();

        return [
            'item_public_id' => ['required', 'string', 'exists:inventory_items,public_id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'purpose' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_public_id.required' => 'Barang inventaris wajib dipilih.',
            'item_public_id.exists' => 'Barang inventaris tidak ditemukan.',
            'quantity.required' => 'Jumlah unit wajib diisi.',
            'quantity.integer' => 'Jumlah unit harus berupa angka bulat.',
            'quantity.min' => 'Jumlah unit minimal 1.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date_format' => 'Format tanggal selesai harus YYYY-MM-DD.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'purpose.required' => 'Keperluan peminjaman wajib diisi.',
            'purpose.min' => 'Keperluan peminjaman minimal 3 karakter.',
            'purpose.max' => 'Keperluan peminjaman maksimal 255 karakter.',
        ];
    }
}
