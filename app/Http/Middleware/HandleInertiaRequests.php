<?php

namespace App\Http\Middleware;

use App\Domain\Akun\Services\NavigationBuilder;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Inventaris\Models\InventoryLoan;
use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Http\Controllers\Pengurus\DocumentRequestController as PengurusDocumentRequestController;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly NavigationBuilder $navigationBuilder,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->loadMissing('userRoles');
        } else {
            $user = null;
        }

        return [
            ...parent::share($request),
            'app' => [
                'name' => (string) config('app.name', 'Nusawarga'),
                'rt_label' => (string) config('nusawarga.rt_label', 'RT 66 Sangatta Utara'),
            ],
            'auth' => [
                'user' => $user !== null ? [
                    'public_id' => $user->public_id,
                    'username' => $user->username,
                    'display_name' => $user->displayName(),
                    'roles' => $user->roleValues(),
                    'must_change_password' => $user->must_change_password,
                ] : null,
            ],
            'nav' => $this->navigationBuilder->forUser($user),
            'counts' => $this->countsFor($user),
            'flash' => [
                'success' => $this->flashString($request, 'success'),
                'error' => $this->flashString($request, 'error'),
                'secret' => $this->flashString($request, 'secret'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array<string, int>
     */
    private function countsFor(?User $user): array
    {
        $counts = [
            'notifikasi_belum_dibaca' => $user !== null ? $user->unreadNotifications()->count() : 0,
        ];

        if ($user !== null && $user->can('viewAnyPengurus', DocumentRequest::class)) {
            $actionableStatuses = PengurusDocumentRequestController::actionableStatusesFor($user);
            $counts['surat_perlu_tindakan'] = $actionableStatuses !== []
                ? DocumentRequest::query()->whereIn('status', $actionableStatuses)->count()
                : 0;
        }

        if ($user !== null && $user->can('viewAny', DataChangeRequest::class)) {
            $counts['perubahan_menunggu'] = DataChangeRequest::query()
                ->where('status', DataChangeRequestStatus::Menunggu->value)
                ->count();
        }

        if ($user !== null && $user->can('approve-dues-rate')) {
            $counts['tarif_menunggu'] = DuesRate::query()
                ->where('status', DuesRateStatus::Draf->value)
                ->count();
        }

        if ($user !== null && $user->can('approve-cash-report')) {
            $counts['laporan_kas_menunggu'] = CashReport::query()
                ->where('status', CashReportStatus::Diajukan->value)
                ->count();
        }

        if ($user !== null && $user->can('viewAnyPengurus', InventoryLoan::class)) {
            $counts['peminjaman_menunggu'] = InventoryLoan::query()
                ->where('status', InventoryLoanStatus::Diajukan->value)
                ->count();
        }

        return $counts;
    }

    private function flashString(Request $request, string $key): ?string
    {
        $value = $request->session()->get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
