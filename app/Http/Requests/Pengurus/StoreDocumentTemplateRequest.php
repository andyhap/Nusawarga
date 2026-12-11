<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Dokumen\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentTemplateRequest extends FormRequest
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
            'body_html' => ['required', 'string', 'max:50000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body_html.required' => 'Isi templat surat wajib diisi.',
            'body_html.max' => 'Isi templat surat terlalu panjang (maksimal 50.000 karakter).',
        ];
    }
}
