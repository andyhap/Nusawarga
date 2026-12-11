<?php

namespace App\Http\Requests\Informasi;

use App\Domain\Informasi\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class UpsertEventRsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('rsvp', $event) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attending' => ['required', 'boolean'],
            'headcount' => ['nullable', 'integer', 'min:0', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attending.required' => 'Pilihan kehadiran wajib diisi.',
            'attending.boolean' => 'Pilihan kehadiran tidak valid.',
            'headcount.integer' => 'Jumlah orang harus berupa angka bulat.',
            'headcount.min' => 'Jumlah orang tidak boleh negatif.',
        ];
    }
}
