<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Dokumen\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;

class ToggleDocumentTypeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $documentType = $this->route('documentType');

        return $documentType instanceof DocumentType
            && ($this->user()?->can('update', $documentType) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_active.required' => 'Status aktif wajib diisi.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }
}
