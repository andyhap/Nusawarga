<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Bansos\Models\BansosProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBansosProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var BansosProgram|null $program */
        $program = $this->route('bansosProgram');

        return $program !== null && ($this->user()?->can('update', $program) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var BansosProgram $program */
        $program = $this->route('bansosProgram');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('bansos_programs', 'name')->ignore($program->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'criteria' => ['sometimes', 'nullable', 'array', 'max:30'],
            'criteria.*.public_id' => ['nullable', 'string', 'size:26'],
            'criteria.*.label' => ['required', 'string', 'max:160'],
            'criteria.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'criteria.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama program bansos wajib diisi.',
            'name.max' => 'Nama program bansos maksimal 120 karakter.',
            'name.unique' => 'Nama program bansos sudah digunakan.',
            'description.max' => 'Deskripsi program maksimal 2000 karakter.',
            'is_active.required' => 'Status aktif program wajib diisi.',
            'criteria.array' => 'Daftar kriteria harus berupa array.',
            'criteria.max' => 'Jumlah kriteria maksimal 30 item.',
            'criteria.*.label.required' => 'Label kriteria wajib diisi.',
            'criteria.*.label.max' => 'Label kriteria maksimal 160 karakter.',
            'criteria.*.sort_order.integer' => 'Urutan kriteria harus berupa angka.',
            'criteria.*.sort_order.min' => 'Urutan kriteria minimal 0.',
        ];
    }
}
