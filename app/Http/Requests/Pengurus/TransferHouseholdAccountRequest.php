<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Akun\Rules\UsernameFormat;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Rules\ValidWhatsAppNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransferHouseholdAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            && ($this->user()?->can('transferAccount', $household) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username');

        if (is_string($username)) {
            $trimmed = Str::lower(trim($username));
            $this->merge([
                'username' => $trimmed !== '' ? $trimmed : null,
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $household = $this->route('household');
        $accountId = $household instanceof Household
            ? $household->account()->value('id')
            : null;

        return [
            'old_head_reason' => ['required', 'string', Rule::in(['meninggal', 'pindah'])],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'new_head_public_id' => ['required', 'string', 'exists:residents,public_id'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', new ValidWhatsAppNumber],
            'username' => [
                'nullable',
                'string',
                new UsernameFormat,
                Rule::unique('users', 'username')->ignore($accountId),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'old_head_reason.required' => 'Alasan pergantian kepala keluarga wajib dipilih.',
            'old_head_reason.in' => 'Alasan harus meninggal atau pindah.',
            'occurred_on.required' => 'Tanggal peristiwa wajib diisi.',
            'occurred_on.before_or_equal' => 'Tanggal peristiwa tidak boleh di masa depan.',
            'new_head_public_id.required' => 'Kepala keluarga baru wajib dipilih.',
            'new_head_public_id.exists' => 'Anggota kepala keluarga baru tidak ditemukan.',
            'username.unique' => 'Username sudah digunakan akun lain.',
        ];
    }
}
