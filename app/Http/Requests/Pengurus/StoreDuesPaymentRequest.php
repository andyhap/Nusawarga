<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentMethod;
use App\Domain\Keuangan\Models\DuesPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDuesPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DuesPayment::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'household_public_id' => ['required', 'string', 'size:26', Rule::exists('households', 'public_id')],
            'paid_on' => ['required', 'string', 'date_format:Y-m-d'],
            'method' => ['required', 'string', Rule::in(DuesPaymentMethod::values())],
            'kind' => ['required', 'string', Rule::in(DuesPaymentKind::values())],
            'note' => [
                Rule::requiredIf(fn (): bool => $this->input('kind') === DuesPaymentKind::Keringanan->value),
                'nullable',
                'string',
                'max:500',
            ],
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.dues_type_public_id' => ['required', 'string', 'size:26', Rule::exists('dues_types', 'public_id')],
            'items.*.period_month' => ['required', 'string', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'household_public_id.required' => 'KK wajib dipilih.',
            'household_public_id.exists' => 'KK tidak ditemukan.',
            'paid_on.required' => 'Tanggal bayar wajib diisi.',
            'paid_on.date_format' => 'Format tanggal bayar harus YYYY-MM-DD.',
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'method.in' => 'Metode pembayaran harus tunai atau transfer.',
            'kind.required' => 'Jenis pencatatan wajib dipilih.',
            'kind.in' => 'Jenis pencatatan harus bayar atau keringanan.',
            'note.required' => 'Keterangan wajib diisi untuk keringanan.',
            'note.max' => 'Keterangan maksimal 500 karakter.',
            'items.required' => 'Pilih minimal satu bulan iuran.',
            'items.min' => 'Pilih minimal satu bulan iuran.',
            'items.*.dues_type_public_id.required' => 'Jenis iuran wajib dipilih.',
            'items.*.dues_type_public_id.exists' => 'Jenis iuran tidak ditemukan.',
            'items.*.period_month.required' => 'Bulan periode wajib diisi.',
            'items.*.period_month.date_format' => 'Format bulan periode harus YYYY-MM.',
        ];
    }
}
