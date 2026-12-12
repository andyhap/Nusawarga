<?php

namespace App\Http\Requests\Pengurus;

use Illuminate\Foundation\Http\FormRequest;

class ToggleComplaintPublicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_public' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_public.required' => 'Status visibilitas publik wajib diisi.',
            'is_public.boolean' => 'Status visibilitas publik harus bernilai benar atau salah.',
        ];
    }
}
