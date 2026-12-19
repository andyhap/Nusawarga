<?php

namespace App\Http\Requests\Dokumen;

use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use Illuminate\Foundation\Http\FormRequest;

class ResubmitDocumentRequestRequest extends FormRequest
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
            'purpose' => ['required', 'string', 'max:255'],
            'field_values' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array', 'max:'.DocumentRequestPresenter::MAX_ATTACHMENTS],
            'attachments.*' => ['file', 'max:'.DocumentRequestPresenter::MAX_ATTACHMENT_KB],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['string', 'size:26'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purpose.required' => 'Keperluan surat wajib diisi.',
            'purpose.max' => 'Keperluan surat maksimal 255 karakter.',
            'field_values.array' => 'Isian formulir surat tidak valid.',
            'attachments.array' => 'Daftar lampiran tidak valid.',
            'attachments.max' => 'Maksimal '.DocumentRequestPresenter::MAX_ATTACHMENTS.' file lampiran.',
            'attachments.*.file' => 'Lampiran harus berupa file yang valid.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
            'remove_attachment_ids.array' => 'Daftar lampiran yang dihapus tidak valid.',
            'remove_attachment_ids.*.string' => 'Lampiran yang dihapus tidak valid.',
            'remove_attachment_ids.*.size' => 'Lampiran yang dihapus tidak valid.',
        ];
    }
}
