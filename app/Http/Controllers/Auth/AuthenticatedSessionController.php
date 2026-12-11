<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Shared\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Middleware\PengurusIdleTimeout;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): Response
    {
        $status = $request->session()->get('status');

        return Inertia::render('Auth/Login', [
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function store(LoginRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var string $username */
        $username = $request->validated('username');
        /** @var string $password */
        $password = $request->validated('password');

        $user = User::query()
            ->where('username', $username)
            ->first();

        if ($user === null || ! $user->is_active || ! Hash::check($password, $user->password)) {
            $auditLogger->log(
                action: 'auth.login_failed',
                subject: $user,
                after: ['username' => $username],
                actor: null,
                actorLabel: $username,
            );

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->put(PengurusIdleTimeout::SESSION_KEY, Date::now()->getTimestamp());

        $user->forceFill([
            'last_login_at' => Date::now(),
        ])->save();

        $auditLogger->log(
            action: 'auth.login',
            subject: $user,
            actor: $user,
        );

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->intended('/');
    }

    public function destroy(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $auditLogger->log(
                action: 'auth.logout',
                subject: $user,
                actor: $user,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
