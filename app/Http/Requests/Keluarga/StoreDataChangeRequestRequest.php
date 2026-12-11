<?php

namespace App\Http\Requests\Keluarga;

use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Services\DataChangeFieldAllowlist;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDataChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', DataChangeRequest::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'resident_public_id' => ['nullable', 'string', 'size:26'],
            'changes' => ['required', 'array', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $changes = $this->input('changes');

            if (! is_array($changes) || $changes === []) {
                return;
            }

            $residentPublicId = $this->input('resident_public_id');
            $isHouseholdScope = $residentPublicId === null || $residentPublicId === '';
            $allowed = $isHouseholdScope
                ? DataChangeFieldAllowlist::householdFields()
                : DataChangeFieldAllowlist::residentFields();

            foreach (array_keys($changes) as $field) {
                if (! is_string($field) || ! in_array($field, $allowed, true)) {
                    $validator->errors()->add(
                        'changes',
                        "Field '{$field}' tidak diizinkan untuk pengajuan perubahan data ini.",
                    );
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
            'resident_public_id.size' => 'ID anggota keluarga tidak valid.',
            'changes.required' => 'Pilih minimal satu field yang ingin diubah.',
            'changes.array' => 'Format perubahan data tidak valid.',
            'changes.min' => 'Pilih minimal satu field yang ingin diubah.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
