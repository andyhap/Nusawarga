<?php

use App\Http\Controllers\Akun\NotificationController;
use App\Http\Controllers\Akun\PasswordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Dokumen\DocumentRequestController as ResidentDocumentRequestController;
use App\Http\Controllers\Files\PrivateFileDownloadController;
use App\Http\Controllers\Informasi\AnnouncementController as ResidentAnnouncementController;
use App\Http\Controllers\Informasi\EmergencyContactController as ResidentEmergencyContactController;
use App\Http\Controllers\Informasi\EventController as ResidentEventController;
use App\Http\Controllers\Informasi\EventRsvpController;
use App\Http\Controllers\Informasi\HomeController;
use App\Http\Controllers\Informasi\StatisticsController;
use App\Http\Controllers\Inventaris\InventoryController as ResidentInventoryController;
use App\Http\Controllers\Inventaris\InventoryLoanController as ResidentInventoryLoanController;
use App\Http\Controllers\Iuran\ResidentDuesController;
use App\Http\Controllers\Keluarga\DataChangeRequestController as KeluargaDataChangeRequestController;
use App\Http\Controllers\Keluarga\HouseholdController as KeluargaHouseholdController;
use App\Http\Controllers\Keuangan\CashReportController as ResidentCashReportController;
use App\Http\Controllers\Pengaduan\ComplaintController as ResidentComplaintController;
use App\Http\Controllers\Pengurus\AccountController;
use App\Http\Controllers\Pengurus\AnnouncementController as PengurusAnnouncementController;
use App\Http\Controllers\Pengurus\ArrearsController;
use App\Http\Controllers\Pengurus\AuditLogController;
use App\Http\Controllers\Pengurus\BansosEligibilityController;
use App\Http\Controllers\Pengurus\BansosProgramController;
use App\Http\Controllers\Pengurus\BansosReportController;
use App\Http\Controllers\Pengurus\CashBookController;
use App\Http\Controllers\Pengurus\CashReportController as PengurusCashReportController;
use App\Http\Controllers\Pengurus\ComplaintController as PengurusComplaintController;
use App\Http\Controllers\Pengurus\DashboardController;
use App\Http\Controllers\Pengurus\DataChangeRequestController as PengurusDataChangeRequestController;
use App\Http\Controllers\Pengurus\DocumentRequestController as PengurusDocumentRequestController;
use App\Http\Controllers\Pengurus\DocumentSettingController;
use App\Http\Controllers\Pengurus\DocumentTypeController;
use App\Http\Controllers\Pengurus\DuesPaymentController;
use App\Http\Controllers\Pengurus\DuesRateController;
use App\Http\Controllers\Pengurus\DuesTypeController;
use App\Http\Controllers\Pengurus\EmergencyContactController as PengurusEmergencyContactController;
use App\Http\Controllers\Pengurus\EventController as PengurusEventController;
use App\Http\Controllers\Pengurus\EventDocumentationController as PengurusEventDocumentationController;
use App\Http\Controllers\Pengurus\HouseholdBillingStartController;
use App\Http\Controllers\Pengurus\HouseholdController as PengurusHouseholdController;
use App\Http\Controllers\Pengurus\InventoryController as PengurusInventoryController;
use App\Http\Controllers\Pengurus\InventoryLoanController as PengurusInventoryLoanController;
use App\Http\Controllers\Pengurus\PopulationEventController as PengurusPopulationEventController;
use App\Http\Controllers\Pengurus\ResidentController as PengurusResidentController;
use App\Http\Controllers\Pengurus\ResidentImportController;
use App\Http\Controllers\Pengurus\RoleController;
use App\Http\Controllers\Pengurus\WhatsAppMessageController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'pengurus.idle'])->group(function (): void {
    Route::get('/akun/kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'pengurus.idle', 'password.changed'])->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::inertia('/dashboard', 'Dashboard')->name('dashboard');

    Route::get('/pengumuman/{announcement}', [ResidentAnnouncementController::class, 'show'])
        ->whereUlid('announcement')
        ->name('pengumuman.show');

    Route::prefix('/kegiatan')->name('kegiatan.')->group(function (): void {
        Route::get('/', [ResidentEventController::class, 'index'])->name('index');
        Route::get('/{event}', [ResidentEventController::class, 'show'])
            ->whereUlid('event')
            ->name('show');
        Route::put('/{event}/kehadiran', [EventRsvpController::class, 'upsert'])
            ->whereUlid('event')
            ->name('rsvp');
    });

    Route::get('/kontak-darurat', [ResidentEmergencyContactController::class, 'index'])->name('kontak-darurat.index');
    Route::get('/statistik', [StatisticsController::class, 'index'])->name('statistik.index');
    Route::get('/iuran', [ResidentDuesController::class, 'index'])->name('iuran.index');
    Route::get('/laporan-kas', [ResidentCashReportController::class, 'index'])->name('laporan-kas.index');
    Route::get('/laporan-kas/{bulan}', [ResidentCashReportController::class, 'show'])
        ->where('bulan', '\d{4}-\d{2}')
        ->name('laporan-kas.show');

    Route::prefix('/pengaduan')->name('pengaduan.')->group(function (): void {
        Route::get('/', [ResidentComplaintController::class, 'index'])->name('index');
        Route::post('/', [ResidentComplaintController::class, 'store'])->name('store');
        Route::get('/{complaint}', [ResidentComplaintController::class, 'show'])
            ->whereUlid('complaint')
            ->name('show');
    });

    Route::prefix('/notifikasi')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/dibaca-semua', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/{notification}/dibaca', [NotificationController::class, 'markRead'])
            ->whereUuid('notification')
            ->name('read');
    });

    Route::get('/files/{module}/{publicId}', PrivateFileDownloadController::class)
        ->where('module', '[a-z0-9_-]+')
        ->where('publicId', '[A-Za-z0-9_-]+')
        ->name('files.show');

    Route::prefix('/keluarga')->name('keluarga.')->group(function (): void {
        Route::get('/', [KeluargaHouseholdController::class, 'show'])->name('show');
        Route::post('/perubahan', [KeluargaDataChangeRequestController::class, 'store'])->name('change-requests.store');
        Route::post('/buka-kk', [KeluargaHouseholdController::class, 'revealKkNumber'])->name('reveal-kk');
        Route::post('/anggota/{resident}/buka-nik', [KeluargaHouseholdController::class, 'revealNik'])
            ->whereUlid('resident')
            ->name('residents.reveal-nik');
    });

    Route::prefix('/pengurus/kk')->name('pengurus.kk.')->group(function (): void {
        Route::get('/', [PengurusHouseholdController::class, 'index'])->name('index');
        Route::post('/cari-identitas', [PengurusHouseholdController::class, 'searchByIdentity'])->name('search-identity');
        Route::post('/', [PengurusHouseholdController::class, 'store'])->name('store');
        Route::get('/{household}', [PengurusHouseholdController::class, 'show'])
            ->whereUlid('household')
            ->name('show');
        Route::put('/{household}', [PengurusHouseholdController::class, 'update'])
            ->whereUlid('household')
            ->name('update');
        Route::post('/{household}/buka-kk', [PengurusHouseholdController::class, 'revealKkNumber'])
            ->whereUlid('household')
            ->name('reveal-kk');
        Route::post('/{household}/anggota', [PengurusResidentController::class, 'store'])
            ->whereUlid('household')
            ->name('residents.store');
        Route::post('/{household}/mutasi', [PengurusPopulationEventController::class, 'storeForHousehold'])
            ->whereUlid('household')
            ->name('mutations.store');
        Route::post('/{household}/alihkan-akun', [PengurusPopulationEventController::class, 'transferAccount'])
            ->whereUlid('household')
            ->name('transfer-account');
        Route::put('/{household}/mulai-tagihan', [HouseholdBillingStartController::class, 'update'])
            ->whereUlid('household')
            ->name('billing-start.update');
    });

    Route::prefix('/pengurus/anggota')->name('pengurus.residents.')->group(function (): void {
        Route::put('/{resident}', [PengurusResidentController::class, 'update'])
            ->whereUlid('resident')
            ->name('update');
        Route::post('/{resident}/mutasi', [PengurusPopulationEventController::class, 'storeForResident'])
            ->whereUlid('resident')
            ->name('mutations.store');
        Route::post('/{resident}/buka-nik', [PengurusResidentController::class, 'revealNik'])
            ->whereUlid('resident')
            ->name('reveal-nik');
    });

    Route::prefix('/pengurus/perubahan')->name('pengurus.perubahan.')->group(function (): void {
        Route::get('/', [PengurusDataChangeRequestController::class, 'index'])->name('index');
        Route::post('/{changeRequest}/putuskan', [PengurusDataChangeRequestController::class, 'decide'])
            ->whereUlid('changeRequest')
            ->name('decide');
    });

    Route::prefix('/pengurus/impor')->name('pengurus.impor.')->middleware('can:import-residents')->group(function (): void {
        Route::get('/', [ResidentImportController::class, 'index'])->name('index');
        Route::get('/templat', [ResidentImportController::class, 'template'])->name('template');
        Route::post('/validasi', [ResidentImportController::class, 'validateImport'])->name('validate');
        Route::post('/commit', [ResidentImportController::class, 'commit'])->name('commit');
        Route::get('/{token}/kredensial', [ResidentImportController::class, 'downloadCredentials'])
            ->where('token', '[a-f0-9]{64}')
            ->name('credentials');
    });

    Route::prefix('/surat')->name('dokumen.')->group(function (): void {
        Route::get('/', [ResidentDocumentRequestController::class, 'index'])->name('index');
        Route::get('/baru/{documentType}', [ResidentDocumentRequestController::class, 'create'])
            ->whereUlid('documentType')
            ->name('create');
        Route::post('/', [ResidentDocumentRequestController::class, 'store'])->name('store');
        Route::get('/{documentRequest}', [ResidentDocumentRequestController::class, 'show'])
            ->whereUlid('documentRequest')
            ->name('show');
        Route::put('/{documentRequest}', [ResidentDocumentRequestController::class, 'update'])
            ->whereUlid('documentRequest')
            ->name('update');
        Route::post('/{documentRequest}/batal', [ResidentDocumentRequestController::class, 'cancel'])
            ->whereUlid('documentRequest')
            ->name('cancel');
        Route::get('/{documentRequest}/pratinjau', [ResidentDocumentRequestController::class, 'preview'])
            ->whereUlid('documentRequest')
            ->name('preview');
        Route::post('/{documentRequest}/salinan', [ResidentDocumentRequestController::class, 'requestCopy'])
            ->whereUlid('documentRequest')
            ->name('copy');
    });

    Route::prefix('/pengurus/surat')->name('pengurus.dokumen.')->group(function (): void {
        Route::get('/', [PengurusDocumentRequestController::class, 'index'])->name('index');
        Route::get('/{documentRequest}', [PengurusDocumentRequestController::class, 'show'])
            ->whereUlid('documentRequest')
            ->name('show');
        Route::post('/{documentRequest}/verifikasi', [PengurusDocumentRequestController::class, 'verify'])
            ->whereUlid('documentRequest')
            ->name('verify');
        Route::post('/{documentRequest}/perlu-perbaikan', [PengurusDocumentRequestController::class, 'requestRevision'])
            ->whereUlid('documentRequest')
            ->name('revision');
        Route::post('/{documentRequest}/tolak', [PengurusDocumentRequestController::class, 'reject'])
            ->whereUlid('documentRequest')
            ->name('reject');
        Route::post('/{documentRequest}/setujui', [PengurusDocumentRequestController::class, 'approve'])
            ->whereUlid('documentRequest')
            ->name('approve');
        Route::get('/{documentRequest}/cetak', [PengurusDocumentRequestController::class, 'print'])
            ->whereUlid('documentRequest')
            ->name('print');
        Route::post('/{documentRequest}/siap-diambil', [PengurusDocumentRequestController::class, 'markReady'])
            ->whereUlid('documentRequest')
            ->name('ready');
        Route::post('/{documentRequest}/diambil', [PengurusDocumentRequestController::class, 'markPickedUp'])
            ->whereUlid('documentRequest')
            ->name('picked-up');
        Route::post('/{documentRequest}/diteruskan-rw', [PengurusDocumentRequestController::class, 'markForwardedToRw'])
            ->whereUlid('documentRequest')
            ->name('forwarded-rw');
    });

    Route::prefix('/pengurus/jenis-surat')->name('pengurus.jenis-surat.')->group(function (): void {
        Route::get('/', [DocumentTypeController::class, 'index'])->name('index');
        Route::post('/', [DocumentTypeController::class, 'store'])->name('store');
        Route::put('/pengaturan', [DocumentSettingController::class, 'update'])->name('settings.update');
        Route::get('/{documentType}', [DocumentTypeController::class, 'edit'])
            ->whereUlid('documentType')
            ->name('edit');
        Route::put('/{documentType}', [DocumentTypeController::class, 'update'])
            ->whereUlid('documentType')
            ->name('update');
        Route::patch('/{documentType}/status', [DocumentTypeController::class, 'toggleStatus'])
            ->whereUlid('documentType')
            ->name('status');
        Route::put('/{documentType}/field', [DocumentTypeController::class, 'syncFields'])
            ->whereUlid('documentType')
            ->name('fields.sync');
        Route::post('/{documentType}/templat', [DocumentTypeController::class, 'storeTemplate'])
            ->whereUlid('documentType')
            ->name('templates.store');
    });

    Route::prefix('/pengurus/akun')->name('pengurus.akun.')->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::patch('/{user}', [AccountController::class, 'update'])->name('update');
        Route::post('/{user}/reset-sandi', [AccountController::class, 'resetPassword'])->name('reset-password');
    });

    Route::prefix('/pengurus/peran')->name('pengurus.peran.')->group(function (): void {
        Route::put('/{user}', [RoleController::class, 'update'])->name('update');
        Route::post('/serah-ketua', [RoleController::class, 'handOverKetua'])->name('handover-ketua');
    });

    Route::get('/pengurus/dashboard', [DashboardController::class, 'index'])
        ->middleware('can:view-dashboard')
        ->name('pengurus.dashboard');

    Route::get('/pengurus/audit', [AuditLogController::class, 'index'])
        ->middleware('can:view-audit-logs')
        ->name('pengurus.audit.index');

    Route::prefix('/pengurus/whatsapp')->name('pengurus.whatsapp.')->group(function (): void {
        Route::get('/', [WhatsAppMessageController::class, 'index'])->name('index');
        Route::post('/{whatsappMessage}/kirim-ulang', [WhatsAppMessageController::class, 'resend'])
            ->whereUlid('whatsappMessage')
            ->name('resend');
    });

    Route::prefix('/pengurus/bansos')->name('pengurus.bansos.')->group(function (): void {
        Route::get('/program', [BansosProgramController::class, 'index'])->name('programs.index');
        Route::post('/program', [BansosProgramController::class, 'store'])->name('programs.store');
        Route::put('/program/{bansosProgram}', [BansosProgramController::class, 'update'])
            ->whereUlid('bansosProgram')
            ->name('programs.update');
        Route::get('/program/{bansosProgram}', [BansosEligibilityController::class, 'index'])
            ->whereUlid('bansosProgram')
            ->name('programs.show');
        Route::put('/kk/{household}', [BansosEligibilityController::class, 'upsert'])
            ->whereUlid('household')
            ->name('households.upsert');
        Route::get('/laporan', [BansosReportController::class, 'download'])->name('report');
    });

    Route::prefix('/pengurus/pengumuman')->name('pengurus.pengumuman.')->group(function (): void {
        Route::get('/', [PengurusAnnouncementController::class, 'index'])->name('index');
        Route::post('/', [PengurusAnnouncementController::class, 'store'])->name('store');
        Route::put('/{announcement}', [PengurusAnnouncementController::class, 'update'])
            ->whereUlid('announcement')
            ->name('update');
        Route::delete('/{announcement}', [PengurusAnnouncementController::class, 'destroy'])
            ->whereUlid('announcement')
            ->name('destroy');
    });

    Route::prefix('/pengurus/kegiatan')->name('pengurus.kegiatan.')->group(function (): void {
        Route::get('/', [PengurusEventController::class, 'index'])->name('index');
        Route::post('/', [PengurusEventController::class, 'store'])->name('store');
        Route::put('/{event}', [PengurusEventController::class, 'update'])
            ->whereUlid('event')
            ->name('update');
        Route::delete('/{event}', [PengurusEventController::class, 'destroy'])
            ->whereUlid('event')
            ->name('destroy');
        Route::get('/{event}/kehadiran', [PengurusEventController::class, 'recap'])
            ->whereUlid('event')
            ->name('recap');
        Route::post('/{event}/dokumentasi', [PengurusEventDocumentationController::class, 'store'])
            ->whereUlid('event')
            ->name('dokumentasi.store');
    });

    Route::prefix('/pengurus/kontak-darurat')->name('pengurus.kontak-darurat.')->group(function (): void {
        Route::get('/', [PengurusEmergencyContactController::class, 'index'])->name('index');
        Route::post('/', [PengurusEmergencyContactController::class, 'store'])->name('store');
        Route::put('/{emergencyContact}', [PengurusEmergencyContactController::class, 'update'])
            ->whereUlid('emergencyContact')
            ->name('update');
        Route::delete('/{emergencyContact}', [PengurusEmergencyContactController::class, 'destroy'])
            ->whereUlid('emergencyContact')
            ->name('destroy');
    });

    Route::prefix('/pengurus/iuran')->name('pengurus.iuran.')->group(function (): void {
        Route::get('/jenis', [DuesTypeController::class, 'index'])->name('jenis.index');
        Route::post('/jenis', [DuesTypeController::class, 'store'])->name('jenis.store');
        Route::put('/jenis/{duesType}', [DuesTypeController::class, 'update'])
            ->whereUlid('duesType')
            ->name('jenis.update');

        Route::post('/tarif', [DuesRateController::class, 'store'])->name('tarif.store');
        Route::put('/tarif/{duesRate}', [DuesRateController::class, 'update'])
            ->whereUlid('duesRate')
            ->name('tarif.update');
        Route::delete('/tarif/{duesRate}', [DuesRateController::class, 'destroy'])
            ->whereUlid('duesRate')
            ->name('tarif.destroy');
        Route::post('/tarif/{duesRate}/setujui', [DuesRateController::class, 'approve'])
            ->whereUlid('duesRate')
            ->name('tarif.approve');
        Route::post('/tarif/{duesRate}/tolak', [DuesRateController::class, 'reject'])
            ->whereUlid('duesRate')
            ->name('tarif.reject');

        Route::get('/pembayaran', [DuesPaymentController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran', [DuesPaymentController::class, 'store'])->name('pembayaran.store');
        Route::post('/pembayaran/{duesPayment}/batal', [DuesPaymentController::class, 'void'])
            ->whereUlid('duesPayment')
            ->name('pembayaran.void');

        Route::get('/tunggakan', [ArrearsController::class, 'index'])->name('tunggakan.index');
    });

    Route::prefix('/pengurus/kas')->name('pengurus.kas.')->group(function (): void {
        Route::get('/', [CashBookController::class, 'index'])->name('index');
        Route::post('/', [CashBookController::class, 'store'])->name('store');
    });

    Route::prefix('/pengurus/laporan-kas')->name('pengurus.laporan-kas.')->group(function (): void {
        Route::get('/', [PengurusCashReportController::class, 'index'])->name('index');
        Route::post('/{bulan}/ajukan', [PengurusCashReportController::class, 'submit'])
            ->where('bulan', '\d{4}-\d{2}')
            ->name('submit');
        Route::post('/{bulan}/setujui', [PengurusCashReportController::class, 'approve'])
            ->where('bulan', '\d{4}-\d{2}')
            ->name('approve');
        Route::post('/{bulan}/tolak', [PengurusCashReportController::class, 'reject'])
            ->where('bulan', '\d{4}-\d{2}')
            ->name('reject');
    });

    Route::prefix('/pengurus/pengaduan')->name('pengurus.pengaduan.')->group(function (): void {
        Route::get('/', [PengurusComplaintController::class, 'index'])->name('index');
        Route::post('/{complaint}/status', [PengurusComplaintController::class, 'updateStatus'])
            ->whereUlid('complaint')
            ->name('status');
        Route::post('/{complaint}/publik', [PengurusComplaintController::class, 'togglePublic'])
            ->whereUlid('complaint')
            ->name('public');
    });

    Route::prefix('/inventaris')->name('inventaris.')->group(function (): void {
        Route::get('/', [ResidentInventoryController::class, 'index'])->name('index');
        Route::get('/{inventoryItem}', [ResidentInventoryController::class, 'show'])
            ->whereUlid('inventoryItem')
            ->name('show');
    });

    Route::prefix('/peminjaman')->name('peminjaman.')->group(function (): void {
        Route::post('/', [ResidentInventoryLoanController::class, 'store'])->name('store');
        Route::post('/{inventoryLoan}/batal', [ResidentInventoryLoanController::class, 'cancel'])
            ->whereUlid('inventoryLoan')
            ->name('cancel');
    });

    Route::prefix('/pengurus/inventaris')->name('pengurus.inventaris.')->group(function (): void {
        Route::get('/', [PengurusInventoryController::class, 'index'])->name('index');
        Route::post('/', [PengurusInventoryController::class, 'store'])->name('store');
        Route::put('/{inventoryItem}', [PengurusInventoryController::class, 'update'])
            ->whereUlid('inventoryItem')
            ->name('update');
    });

    Route::prefix('/pengurus/peminjaman')->name('pengurus.peminjaman.')->group(function (): void {
        Route::post('/{inventoryLoan}/setujui', [PengurusInventoryLoanController::class, 'approve'])
            ->whereUlid('inventoryLoan')
            ->name('approve');
        Route::post('/{inventoryLoan}/tolak', [PengurusInventoryLoanController::class, 'reject'])
            ->whereUlid('inventoryLoan')
            ->name('reject');
        Route::post('/{inventoryLoan}/batal', [PengurusInventoryLoanController::class, 'cancel'])
            ->whereUlid('inventoryLoan')
            ->name('cancel');
        Route::post('/{inventoryLoan}/dipinjam', [PengurusInventoryLoanController::class, 'markBorrowed'])
            ->whereUlid('inventoryLoan')
            ->name('borrowed');
        Route::post('/{inventoryLoan}/dikembalikan', [PengurusInventoryLoanController::class, 'markReturned'])
            ->whereUlid('inventoryLoan')
            ->name('returned');
    });
});
