<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Keuangan\Models\DuesRate;
use Illuminate\Foundation\Http\FormRequest;

class ApproveDuesRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $duesRate = $this->route('duesRate');

        return $duesRate instanceof DuesRate
            && ($this->user()?->can('approve', $duesRate) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_note.max' => 'Catatan persetujuan maksimal 500 karakter.',
        ];
    }
}
