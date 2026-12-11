<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Akun\Actions\CreateAccount;
use App\Domain\Akun\Actions\ResetAccountPassword;
use App\Domain\Akun\Actions\UpdateAccount;
use App\Domain\Akun\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\ResetAccountPasswordRequest;
use App\Http\Requests\Pengurus\StoreAccountRequest;
use App\Http\Requests\Pengurus\UpdateAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = is_string($request->query('status')) ? $request->query('status') : 'semua';

        if (! in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }

        $paginator = User::query()
            ->with('userRoles')
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where('username', 'ILIKE', "%{$escaped}%");
            })
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('username')
            ->paginate(20)
            ->withQueryString();

        $currentKetua = User::query()
            ->whereHas('userRoles', fn ($query) => $query->where('role', Role::Ketua->value))
            ->first();

        $data = $paginator->getCollection()
            ->map(static fn (User $account): array => [
                'public_id' => $account->public_id,
                'username' => $account->username,
                'display_name' => $account->displayName(),
                'roles' => $account->roleValues(),
                'is_active' => $account->is_active,
                'must_change_password' => $account->must_change_password,
                'last_login_at' => $account->last_login_at?->toIso8601String(),
                'can' => [
                    'update' => $actor->can('update', $account),
                    'reset_password' => $actor->can('resetPassword', $account),
                    'deactivate' => $actor->can('deactivate', $account),
                    'manage_roles' => $actor->can('manageRoles', $account),
                ],
            ])
            ->values()
            ->all();

        return Inertia::render('Pengurus/Akun/Index', [
            'accounts' => [
                'data' => $data,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
                'links' => [
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'assignable_roles' => [Role::Sekretaris->value, Role::Bendahara->value],
            'current_ketua' => $currentKetua !== null ? [
                'public_id' => $currentKetua->public_id,
                'username' => $currentKetua->username,
                'display_name' => $currentKetua->displayName(),
            ] : null,
            'can' => [
                'create' => $actor->can('create', User::class),
                'handover_ketua' => $actor->can('handOverKetua', User::class),
            ],
        ]);
    }

    public function store(StoreAccountRequest $request, CreateAccount $action): RedirectResponse
    {
        Gate::authorize('create', User::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var string $username */
        $username = $request->validated('username');

        $created = $action->handle($username, null, $actor);

        return to_route('pengurus.akun.index')
            ->with('success', "Akun {$created->user->username} berhasil dibuat.")
            ->with('secret', $created->temporaryPassword);
    }

    public function update(UpdateAccountRequest $request, User $user, UpdateAccount $action): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{username?: string, is_active?: bool} $validated */
        $validated = $request->validated();

        $action->handle($user, $validated, $actor);

        return to_route('pengurus.akun.index')
            ->with('success', 'Data akun berhasil diperbarui.');
    }

    public function resetPassword(
        ResetAccountPasswordRequest $request,
        User $user,
        ResetAccountPassword $action,
    ): RedirectResponse {
        Gate::authorize('resetPassword', $user);

        /** @var User $actor */
        $actor = $request->user();

        $temporaryPassword = $action->handle($user, $actor);

        return to_route('pengurus.akun.index')
            ->with('success', "Kata sandi untuk {$user->username} berhasil direset.")
            ->with('secret', $temporaryPassword);
    }
}
