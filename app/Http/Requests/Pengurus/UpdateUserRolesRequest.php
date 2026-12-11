<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Akun\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return $target instanceof User
            && ($this->user()?->can('manageRoles', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array'],
            'roles.*' => [
                'string',
                Rule::in([Role::Sekretaris->value, Role::Bendahara->value]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'roles.present' => 'Daftar peran wajib dikirim.',
            'roles.array' => 'Daftar peran harus berupa array.',
            'roles.*.in' => 'Peran yang dipilih hanya boleh Sekretaris atau Bendahara.',
        ];
    }
}
