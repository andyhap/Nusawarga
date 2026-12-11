<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Rules\ValidIdentifierNumber;
use Illuminate\Foundation\Http\FormRequest;

class SearchHouseholdIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('searchByIdentity', Household::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'identity_number' => ['required', 'string', new ValidIdentifierNumber('NIK atau No. KK')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identity_number.required' => 'NIK atau No. KK wajib diisi.',
        ];
    }
}
