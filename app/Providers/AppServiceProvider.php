<?php

namespace App\Providers;

use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Files\PrivateFileRegistry;
use App\Models\User;
use App\Policies\UserPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(FieldEncrypter::class, fn (): FieldEncrypter => FieldEncrypter::fromConfig());
        $this->app->singleton(BlindIndex::class, fn (): BlindIndex => BlindIndex::fromConfig());
        $this->app->singleton(PrivateFileRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePolicies();
        $this->configureRateLimiting();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }

    protected function configurePolicies(): void
    {
        Gate::policy(User::class, UserPolicy::class);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $username = Str::lower(trim((string) $request->input('username', '')));
            $ip = (string) $request->ip();

            $tooManyAttempts = static function (Request $req, array $headers): Response {
                $retryAfter = isset($headers['Retry-After']) && is_numeric($headers['Retry-After'])
                    ? (int) $headers['Retry-After']
                    : 900;
                $minutes = max(1, (int) ceil($retryAfter / 60));

                return response("Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit.", 429, $headers);
            };

            return [
                Limit::perMinutes(15, 5)->by($username.'|'.$ip)->response($tooManyAttempts),
                Limit::perMinutes(15, 20)->by($ip)->response($tooManyAttempts),
            ];
        });
    }
}
