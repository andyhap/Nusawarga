<?php

namespace App\Providers;

use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Files\PrivateFileRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
