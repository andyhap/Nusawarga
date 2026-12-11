<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertHouseholdBansosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageEligibility', BansosProgram::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'program_public_id' => ['required', 'string', 'size:26', Rule::exists('bansos_programs', 'public_id')],
            'status' => ['required', 'string', Rule::in(BansosStatus::values())],
            'note' => ['nullable', 'string', 'max:1000'],
            'criteria' => ['sometimes', 'array', 'max:50'],
            'criteria.*.criterion_public_id' => ['required', 'string', 'size:26'],
            'criteria.*.is_met' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'program_public_id.required' => 'Program bansos wajib dipilih.',
            'program_public_id.exists' => 'Program bansos tidak ditemukan.',
            'status.required' => 'Status kelayakan wajib dipilih.',
            'status.in' => 'Status kelayakan tidak valid.',
            'note.max' => 'Catatan maksimal 1000 karakter.',
            'criteria.array' => 'Checklist kriteria harus berupa array.',
            'criteria.*.criterion_public_id.required' => 'ID kriteria wajib diisi.',
            'criteria.*.is_met.required' => 'Status terpenuhi kriteria wajib diisi.',
            'criteria.*.is_met.boolean' => 'Status terpenuhi kriteria harus bernilai benar atau salah.',
        ];
    }
}
