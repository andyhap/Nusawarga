<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Models\DuesRate;
use Illuminate\Foundation\Http\FormRequest;

class RejectDuesRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $duesRate = $this->route('duesRate');

        return $duesRate instanceof DuesRate
            && ($this->user()?->can('reject', $duesRate) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision_note' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_note.required' => 'Catatan penolakan wajib diisi.',
            'decision_note.max' => 'Catatan penolakan maksimal 500 karakter.',
        ];
    }
}
