<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Services\ResidentImportSchema;
use Illuminate\Foundation\Http\FormRequest;

class ValidateResidentImportRequest extends FormRequest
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
            'file' => ['required', 'file', 'max:'.$maxKilobytes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File impor wajib dipilih.',
            'file.file' => 'Unggahan harus berupa file yang valid.',
            'file.max' => 'Ukuran file melebihi batas maksimum 5 MB.',
        ];
    }
}
