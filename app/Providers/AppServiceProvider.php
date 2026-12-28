<?php

namespace App\Providers;

use App\Domain\Akun\Enums\Role;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Services\DocumentAttachmentResolver;
use App\Domain\Informasi\Models\Announcement;
use App\Domain\Informasi\Models\EmergencyContact;
use App\Domain\Informasi\Models\Event as CommunityEvent;
use App\Domain\Informasi\Services\AnnouncementImageResolver;
use App\Domain\Informasi\Services\EventDocumentationPhotoResolver;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\CashReceiptResolver;
use App\Domain\Notifikasi\Contracts\WhatsAppSender;
use App\Domain\Notifikasi\Listeners\HandleDocumentRequestStatusChanged;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Notifikasi\Services\WhatsAppSenderFactory;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Services\ComplaintPhotoResolver;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Backup\LogBackupEvents;
use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Files\PrivateFileRegistry;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BansosProgramPolicy;
use App\Policies\CashEntryPolicy;
use App\Policies\CashReportPolicy;
use App\Policies\ComplaintPolicy;
use App\Policies\DataChangeRequestPolicy;
use App\Policies\DocumentRequestPolicy;
use App\Policies\DocumentTypePolicy;
use App\Policies\DuesPaymentPolicy;
use App\Policies\DuesRatePolicy;
use App\Policies\DuesTypePolicy;
use App\Policies\EmergencyContactPolicy;
use App\Policies\EventPolicy;
use App\Policies\HouseholdPolicy;
use App\Policies\InventoryItemPolicy;
use App\Policies\InventoryLoanPolicy;
use App\Policies\ResidentPolicy;
use App\Policies\UserPolicy;
use App\Policies\WhatsAppMessagePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\CleanupWasSuccessful;
use Spatie\Backup\Events\HealthyBackupWasFound;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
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
        $this->app->singleton(HtmlSanitizer::class);
        $this->app->bind(WhatsAppSender::class, fn (): WhatsAppSender => WhatsAppSenderFactory::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePolicies();
        $this->configureGates();
        $this->configurePrivateFiles();
        $this->configureEvents();
        $this->configureRateLimiting();
        $this->configureDevCommands();
    }

    /**
     * `composer run dev` memproses antrean yang sama dengan worker di Compose dan Quadlet.
     * Notifikasi in-app dan WhatsApp masuk ke antrean `notifications`.
     */
    protected function configureDevCommands(): void
    {
        DevCommands::artisan('queue:listen --queue=notifications,default --tries=1 --timeout=0', 'queue');
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if ((bool) config('app.force_https', false)) {
            URL::forceScheme('https');
        }
    }

    protected function configurePolicies(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Household::class, HouseholdPolicy::class);
        Gate::policy(Resident::class, ResidentPolicy::class);
        Gate::policy(DataChangeRequest::class, DataChangeRequestPolicy::class);
        Gate::policy(DocumentType::class, DocumentTypePolicy::class);
        Gate::policy(DocumentRequest::class, DocumentRequestPolicy::class);
        Gate::policy(WhatsAppMessage::class, WhatsAppMessagePolicy::class);
        Gate::policy(BansosProgram::class, BansosProgramPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(CommunityEvent::class, EventPolicy::class);
        Gate::policy(EmergencyContact::class, EmergencyContactPolicy::class);
        Gate::policy(DuesType::class, DuesTypePolicy::class);
        Gate::policy(DuesRate::class, DuesRatePolicy::class);
        Gate::policy(DuesPayment::class, DuesPaymentPolicy::class);
        Gate::policy(CashEntry::class, CashEntryPolicy::class);
        Gate::policy(CashReport::class, CashReportPolicy::class);
        Gate::policy(Complaint::class, ComplaintPolicy::class);
        Gate::policy(InventoryItem::class, InventoryItemPolicy::class);
        Gate::policy(InventoryLoan::class, InventoryLoanPolicy::class);
    }

    protected function configureEvents(): void
    {
        Event::listen(
            DocumentRequestStatusChanged::class,
            HandleDocumentRequestStatusChanged::class,
        );

        Event::listen(BackupWasSuccessful::class, [LogBackupEvents::class, 'handleBackupWasSuccessful']);
        Event::listen(BackupHasFailed::class, [LogBackupEvents::class, 'handleBackupHasFailed']);
        Event::listen(CleanupWasSuccessful::class, [LogBackupEvents::class, 'handleCleanupWasSuccessful']);
        Event::listen(CleanupHasFailed::class, [LogBackupEvents::class, 'handleCleanupHasFailed']);
        Event::listen(HealthyBackupWasFound::class, [LogBackupEvents::class, 'handleHealthyBackupWasFound']);
        Event::listen(UnhealthyBackupWasFound::class, [LogBackupEvents::class, 'handleUnhealthyBackupWasFound']);
    }

    protected function configurePrivateFiles(): void
    {
        $registry = $this->app->make(PrivateFileRegistry::class);
        $registry->register('lampiran', DocumentAttachmentResolver::class);
        $registry->register('pengumuman', AnnouncementImageResolver::class);
        $registry->register('nota', CashReceiptResolver::class);
        $registry->register('pengaduan', ComplaintPhotoResolver::class);
        $registry->register('dokumentasi', EventDocumentationPhotoResolver::class);
    }

    protected function configureGates(): void
    {
        Gate::define('pengurus', static fn (User $user): bool => $user->isPengurus());
        Gate::define('ketua', static fn (User $user): bool => $user->isKetua());
        Gate::define('sekretaris', static fn (User $user): bool => $user->isSekretaris());
        Gate::define('bendahara', static fn (User $user): bool => $user->isBendahara());

        Gate::define('view-audit-logs', static fn (User $user): bool => $user->isKetua());
        Gate::define('view-dashboard', static fn (User $user): bool => $user->isKetua());
        Gate::define('approve-dues-rate', static fn (User $user): bool => $user->isKetua());
        Gate::define('approve-cash-report', static fn (User $user): bool => $user->isKetua());
        Gate::define('manage-accounts', static fn (User $user): bool => $user->hasAnyRole([Role::Sekretaris, Role::Ketua]));
        Gate::define('manage-roles', static fn (User $user): bool => $user->isKetua());
        Gate::define('import-residents', static fn (User $user): bool => $user->isSekretaris());
        Gate::define('manage-document-settings', static fn (User $user): bool => $user->hasAnyRole([Role::Sekretaris, Role::Ketua]));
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
