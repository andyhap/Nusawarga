<?php

namespace App\Http\Middleware;

use App\Domain\Shared\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

class PengurusIdleTimeout
{
    public const SESSION_KEY = 'pengurus_last_activity_at';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'Sesi berakhir.')
                ->with('error', 'Sesi berakhir.');
        }

        if ($user->isPengurus()) {
            $now = Date::now()->getTimestamp();
            $timeoutSeconds = $this->timeoutMinutes() * 60;
            $lastActivity = $request->session()->get(self::SESSION_KEY);

            if (is_int($lastActivity) && ($now - $lastActivity) > $timeoutSeconds) {
                $this->auditLogger->log(
                    action: 'auth.logout',
                    subject: $user,
                    after: ['reason' => 'idle_timeout'],
                    actor: $user,
                );

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('status', 'Sesi berakhir.')
                    ->with('error', 'Sesi berakhir.');
            }

            $request->session()->put(self::SESSION_KEY, $now);
        }

        return $next($request);
    }

    private function timeoutMinutes(): int
    {
        $minutes = config('nusawarga.auth.pengurus_idle_timeout_minutes', 480);

        return is_numeric($minutes) ? max(1, (int) $minutes) : 480;
    }
}
