<?php

namespace App\Http\Requests\Pengurus;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ResetAccountPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return $target instanceof User
            && ($this->user()?->can('resetPassword', $target) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
