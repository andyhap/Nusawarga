<?php

namespace App\Http\Requests\Pengurus;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HandOverKetuaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('handOverKetua', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'target_user_public_id' => [
                'required',
                'string',
                Rule::exists('users', 'public_id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_user_public_id.required' => 'Akun penerima peran Ketua RT wajib dipilih.',
            'target_user_public_id.exists' => 'Akun tujuan tidak ditemukan.',
        ];
    }
}
