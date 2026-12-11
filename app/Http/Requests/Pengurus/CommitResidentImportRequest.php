<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Services\ResidentImportSchema;
use Illuminate\Foundation\Http\FormRequest;

class CommitResidentImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import-residents') ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $maxKilobytes = (int) (ResidentImportSchema::MAX_FILE_BYTES / 1024);

        return [
            'batch_public_id' => ['nullable', 'string', 'size:26', 'required_without:file'],
            'file' => ['nullable', 'file', 'max:'.$maxKilobytes, 'required_without:batch_public_id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_public_id.required_without' => 'Lakukan validasi file terlebih dahulu sebelum menyimpan impor.',
            'batch_public_id.size' => 'Identitas sesi validasi tidak valid.',
            'file.required_without' => 'File impor wajib dipilih bila tidak memakai hasil validasi.',
            'file.file' => 'Unggahan harus berupa file yang valid.',
            'file.max' => 'Ukuran file melebihi batas maksimum 5 MB.',
        ];
    }
}
