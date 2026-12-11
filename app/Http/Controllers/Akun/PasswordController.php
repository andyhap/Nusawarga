<?php

namespace App\Http\Controllers\Akun;

use App\Domain\Akun\Actions\ChangeOwnPassword;
use App\Domain\Akun\Rules\PasswordPolicy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akun\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Akun/KataSandi', [
            'must_change_password' => $user->must_change_password,
            'min_password_length' => $user->minimumPasswordLength(),
            'max_password_bytes' => PasswordPolicy::MAX_BYTES,
        ]);
    }

    public function update(ChangePasswordRequest $request, ChangeOwnPassword $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $wasForced = $user->must_change_password;

        /** @var string $newPassword */
        $newPassword = $request->validated('password');

        $action->handle($user, $newPassword, $request->session()->getId());

        if ($wasForced) {
            return redirect('/')
                ->with('success', 'Kata sandi berhasil diperbarui.');
        }

        return to_route('password.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
