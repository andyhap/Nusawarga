<?php

namespace App\Http\Requests\Pengurus;

use Illuminate\Foundation\Http\FormRequest;

class RejectCashReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKetua() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_note' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_note.required' => 'Catatan penolakan wajib diisi.',
            'rejection_note.max' => 'Catatan penolakan maksimal 500 karakter.',
        ];
    }
}
