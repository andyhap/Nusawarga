<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Models\Resident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResidentMutationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resident = $this->route('resident');

        return $resident instanceof Resident
            && ($this->user()?->can('mutate', $resident) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $nonHeadRelationships = array_values(array_filter(
            FamilyRelationship::values(),
            static fn (string $rel): bool => $rel !== FamilyRelationship::KepalaKeluarga->value,
        ));

        return [
            'type' => ['required', 'string', Rule::in([
                PopulationEventType::Meninggal->value,
                PopulationEventType::PindahKeluar->value,
                PopulationEventType::PindahKk->value,
                PopulationEventType::GantiKepala->value,
            ])],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'to_household_public_id' => [
                'nullable',
                'required_if:type,pindah_kk',
                'string',
                'exists:households,public_id',
            ],
            'new_family_relationship' => [
                'nullable',
                'string',
                Rule::in(FamilyRelationship::values()),
            ],
            'previous_head_relationship' => [
                'nullable',
                'string',
                Rule::in($nonHeadRelationships),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis mutasi wajib dipilih.',
            'type.in' => 'Jenis mutasi tidak valid.',
            'occurred_on.required' => 'Tanggal peristiwa wajib diisi.',
            'occurred_on.before_or_equal' => 'Tanggal peristiwa tidak boleh di masa depan.',
            'to_household_public_id.required_if' => 'KK tujuan wajib dipilih untuk mutasi pindah KK.',
            'to_household_public_id.exists' => 'KK tujuan tidak ditemukan.',
            'new_family_relationship.in' => 'Hubungan keluarga tujuan tidak valid.',
            'previous_head_relationship.in' => 'Hubungan baru kepala keluarga lama tidak valid.',
        ];
    }
}
