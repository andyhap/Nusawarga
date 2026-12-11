<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $documentType = $this->route('documentType');

        return $documentType instanceof DocumentType
            && ($this->user()?->can('update', $documentType) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge([
                'code' => strtoupper(trim($this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DocumentType|null $documentType */
        $documentType = $this->route('documentType');

        return [
            'code' => [
                'required',
                'string',
                'min:2',
                'max:20',
                'regex:/^[A-Z0-9_-]{2,20}$/',
                Rule::unique('document_types', 'code')->ignore($documentType?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment_policy' => ['required', 'string', Rule::in(AttachmentPolicy::values())],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode jenis surat wajib diisi.',
            'code.regex' => 'Kode jenis surat hanya boleh berisi huruf kapital, angka, garis bawah, atau tanda hubung (2–20 karakter).',
            'code.unique' => 'Kode jenis surat sudah digunakan.',
            'name.required' => 'Nama jenis surat wajib diisi.',
            'name.max' => 'Nama jenis surat maksimal 100 karakter.',
            'attachment_policy.required' => 'Kebijakan lampiran wajib dipilih.',
            'attachment_policy.in' => 'Kebijakan lampiran tidak valid.',
            'is_active.required' => 'Status aktif wajib dipilih.',
        ];
    }
}
