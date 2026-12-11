<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncDocumentTypeFieldsRequest extends FormRequest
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
            'fields' => ['present', 'array', 'max:30'],
            'fields.*.key' => [
                'required',
                'string',
                'max:40',
                'regex:/^[a-z][a-z0-9_]*$/',
                'distinct',
            ],
            'fields.*.label' => ['required', 'string', 'max:100'],
            'fields.*.input_type' => ['required', 'string', Rule::in(DocumentFieldInputType::values())],
            'fields.*.options' => ['nullable', 'array', 'max:50'],
            'fields.*.options.*' => ['required', 'string', 'max:100'],
            'fields.*.is_required' => ['required', 'boolean'],
            'fields.*.max_length' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'fields.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $fields = $this->input('fields', []);

            if (! is_array($fields)) {
                return;
            }

            foreach ($fields as $index => $field) {
                if (! is_array($field)) {
                    continue;
                }

                if (($field['input_type'] ?? null) === DocumentFieldInputType::Select->value) {
                    $options = is_array($field['options'] ?? null)
                        ? array_values(array_filter(
                            array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $field['options']),
                            static fn (string $v): bool => $v !== '',
                        ))
                        : [];

                    if ($options === []) {
                        $validator->errors()->add(
                            "fields.{$index}.options",
                            'Field bertipe pilihan (select) harus memiliki minimal satu opsi.',
                        );
                    }
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fields.present' => 'Daftar field wajib dikirim.',
            'fields.*.key.required' => 'Key field wajib diisi.',
            'fields.*.key.regex' => 'Key field harus diawali huruf kecil dan hanya boleh berisi huruf kecil, angka, dan garis bawah.',
            'fields.*.key.distinct' => 'Key field tidak boleh duplikat dalam satu jenis surat.',
            'fields.*.label.required' => 'Label field wajib diisi.',
            'fields.*.input_type.required' => 'Tipe input field wajib dipilih.',
            'fields.*.input_type.in' => 'Tipe input field tidak valid.',
            'fields.*.max_length.min' => 'Panjang maksimal harus minimal 1.',
        ];
    }
}
