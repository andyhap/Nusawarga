<?php

namespace App\Domain\Akun\Services;

use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Informasi\Models\Announcement;
use App\Domain\Inventaris\Models\InventoryItem;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\CashReport;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Models\DataChangeRequest;
use App\Domain\Warga\Models\Household;
use App\Models\User;

final class NavigationBuilder
{
    /**
     * @return array{pengurus: bool, items: list<string>}
     */
    public function forUser(?User $user): array
    {
        if ($user === null) {
            return [
                'pengurus' => false,
                'items' => [],
            ];
        }

        $items = [];

        if ($user->can('view-dashboard')) {
            $items[] = 'dashboard';
        }

        if ($user->can('viewAny', Household::class)) {
            $items[] = 'warga.kk';
        }

        if ($user->can('viewAny', DataChangeRequest::class)) {
            $items[] = 'warga.perubahan';
        }

        if ($user->can('import-residents')) {
            $items[] = 'warga.impor';
        }

        if ($user->can('viewAnyPengurus', DocumentRequest::class)) {
            $items[] = 'surat.antrian';
        }

        if ($user->can('viewAny', DocumentType::class)) {
            $items[] = 'surat.jenis';
        }

        if ($user->can('viewAny', WhatsAppMessage::class)) {
            $items[] = 'whatsapp.log';
        }

        if ($user->can('viewAny', DuesPayment::class)) {
            $items[] = 'iuran.pembayaran';
            $items[] = 'iuran.tunggakan';
        }

        if ($user->can('viewAny', DuesType::class)) {
            $items[] = 'iuran.jenis';
        }

        if ($user->can('viewAny', CashEntry::class)) {
            $items[] = 'kas.buku';
        }

        if ($user->can('viewAnyPengurus', CashReport::class)) {
            $items[] = 'kas.laporan';
        }

        if ($user->can('viewAny', BansosProgram::class)) {
            $items[] = 'bansos';
        }

        if ($user->can('manage', Announcement::class)) {
            $items[] = 'informasi.kelola';
        }

        if ($user->can('viewAnyPengurus', Complaint::class)) {
            $items[] = 'pengaduan.antrian';
        }

        if ($user->can('manage', InventoryItem::class)) {
            $items[] = 'inventaris.kelola';
        }

        if ($user->can('viewAny', User::class)) {
            $items[] = 'akun.kelola';
        }

        if ($user->can('viewAny', AuditLog::class)) {
            $items[] = 'audit';
        }

        return [
            'pengurus' => $user->isPengurus(),
            'items' => $items,
        ];
    }
}
