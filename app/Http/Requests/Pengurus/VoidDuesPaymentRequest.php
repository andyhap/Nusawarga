<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentMethod;
use App\Domain\Keuangan\Models\DuesPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoidDuesPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $duesPayment = $this->route('duesPayment');

        return $duesPayment instanceof DuesPayment
            && ($this->user()?->can('void', $duesPayment) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasReplacement = is_array($this->input('replacement'));

        return [
            'void_reason' => ['required', 'string', 'max:500'],
            'replacement' => ['nullable', 'array'],
            'replacement.paid_on' => [Rule::requiredIf($hasReplacement), 'string', 'date_format:Y-m-d'],
            'replacement.method' => [Rule::requiredIf($hasReplacement), 'string', Rule::in(DuesPaymentMethod::values())],
            'replacement.kind' => [Rule::requiredIf($hasReplacement), 'string', Rule::in(DuesPaymentKind::values())],
            'replacement.note' => [
                Rule::requiredIf(fn (): bool => $hasReplacement && $this->input('replacement.kind') === DuesPaymentKind::Keringanan->value),
                'nullable',
                'string',
                'max:500',
            ],
            'replacement.dues_type_public_id' => ['nullable', 'string', 'size:26', Rule::exists('dues_types', 'public_id')],
            'replacement.period_month' => ['nullable', 'string', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'void_reason.required' => 'Alasan pembatalan wajib diisi.',
            'void_reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
            'replacement.paid_on.required' => 'Tanggal bayar pengganti wajib diisi.',
            'replacement.paid_on.date_format' => 'Format tanggal bayar pengganti harus YYYY-MM-DD.',
            'replacement.method.required' => 'Metode pembayaran pengganti wajib dipilih.',
            'replacement.method.in' => 'Metode pembayaran pengganti harus tunai atau transfer.',
            'replacement.kind.required' => 'Jenis pencatatan pengganti wajib dipilih.',
            'replacement.kind.in' => 'Jenis pencatatan pengganti harus bayar atau keringanan.',
            'replacement.note.required' => 'Keterangan wajib diisi untuk pengganti berjenis keringanan.',
            'replacement.dues_type_public_id.exists' => 'Jenis iuran pengganti tidak ditemukan.',
            'replacement.period_month.date_format' => 'Format bulan periode pengganti harus YYYY-MM.',
        ];
    }
}
