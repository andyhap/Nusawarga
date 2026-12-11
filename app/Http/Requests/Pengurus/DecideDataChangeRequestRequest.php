<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideDataChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $changeRequest = $this->route('changeRequest');

        return $user instanceof User
            && $changeRequest instanceof DataChangeRequest
            && $user->can('decide', $changeRequest);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                'string',
                Rule::in([
                    DataChangeRequestStatus::Disetujui->value,
                    DataChangeRequestStatus::Ditolak->value,
                ]),
            ],
            'review_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->input('decision') === DataChangeRequestStatus::Ditolak->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',
            'decision.in' => 'Keputusan harus disetujui atau ditolak.',
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.max' => 'Catatan keputusan maksimal 500 karakter.',
        ];
    }
}
