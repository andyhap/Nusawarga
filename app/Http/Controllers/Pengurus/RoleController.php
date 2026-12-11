<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Akun\Actions\AssignRole;
use App\Domain\Akun\Actions\HandOverKetua;
use App\Domain\Akun\Actions\RevokeRole;
use App\Domain\Akun\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\HandOverKetuaRequest;
use App\Http\Requests\Pengurus\UpdateUserRolesRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RoleController extends Controller
{
    public function update(
        UpdateUserRolesRequest $request,
        User $user,
        AssignRole $assignRole,
        RevokeRole $revokeRole,
    ): RedirectResponse {
        Gate::authorize('manageRoles', $user);

        /** @var User $actor */
        $actor = $request->user();

        /** @var list<string> $requestedRoles */
        $requestedRoles = array_values(array_unique($request->validated('roles')));

        DB::transaction(function () use ($user, $requestedRoles, $actor, $assignRole, $revokeRole): void {
            $user->load('userRoles');

            foreach ([Role::Sekretaris, Role::Bendahara] as $manageableRole) {
                $wantsRole = in_array($manageableRole->value, $requestedRoles, true);
                $hasRole = $user->hasRole($manageableRole);

                if ($wantsRole && ! $hasRole) {
                    $assignRole->handle($user, $manageableRole, $actor);
                } elseif (! $wantsRole && $hasRole) {
                    $revokeRole->handle($user, $manageableRole, $actor);
                }
            }
        });

        return to_route('pengurus.akun.index')
            ->with('success', "Peran untuk {$user->username} berhasil diperbarui.");
    }

    public function handOverKetua(
        HandOverKetuaRequest $request,
        HandOverKetua $action,
    ): RedirectResponse {
        Gate::authorize('handOverKetua', User::class);

        /** @var User $actor */
        $actor = $request->user();

        /** @var string $targetPublicId */
        $targetPublicId = $request->validated('target_user_public_id');

        /** @var User $target */
        $target = User::query()
            ->with('userRoles')
            ->where('public_id', $targetPublicId)
            ->firstOrFail();

        $action->handle($target, $actor);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Peran Ketua RT berhasil diserahkan. Silakan masuk kembali.');
    }
}
