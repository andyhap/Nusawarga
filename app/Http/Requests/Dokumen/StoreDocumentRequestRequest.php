<?php

namespace App\Http\Requests\Dokumen;

use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequestRequest extends FormRequest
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
            'document_type_public_id' => ['required', 'string', 'size:26'],
            'applicant_resident_public_id' => ['required', 'string', 'size:26'],
            'purpose' => ['required', 'string', 'max:255'],
            'field_values' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array', 'max:'.DocumentRequestPresenter::MAX_ATTACHMENTS],
            'attachments.*' => ['file', 'max:'.DocumentRequestPresenter::MAX_ATTACHMENT_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'document_type_public_id.required' => 'Jenis surat wajib dipilih.',
            'document_type_public_id.string' => 'Jenis surat tidak valid.',
            'document_type_public_id.size' => 'Jenis surat tidak valid.',
            'applicant_resident_public_id.required' => 'Pemohon wajib dipilih.',
            'applicant_resident_public_id.string' => 'Pemohon tidak valid.',
            'applicant_resident_public_id.size' => 'Pemohon tidak valid.',
            'purpose.required' => 'Keperluan surat wajib diisi.',
            'purpose.max' => 'Keperluan surat maksimal 255 karakter.',
            'field_values.array' => 'Isian formulir surat tidak valid.',
            'attachments.array' => 'Daftar lampiran tidak valid.',
            'attachments.max' => 'Maksimal '.DocumentRequestPresenter::MAX_ATTACHMENTS.' file lampiran.',
            'attachments.*.file' => 'Lampiran harus berupa file yang valid.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
        ];
    }
}
