import type { StatusModule } from '@/types/shared';

export type { StatusModule };

export type StatusTone =
    | 'hijau_tebal'
    | 'hijau'
    | 'biru'
    | 'kuning'
    | 'merah'
    | 'ungu'
    | 'abu';

export interface StatusMeta {
    label: string;
    tone: StatusTone;
    className: string;
}

interface StatusDefinition {
    label: string;
    tone: StatusTone;
}

export const STATUS_TONE_CLASSES: Record<StatusTone, string> = {
    hijau_tebal: 'bg-emerald-700 text-white border-emerald-700',
    hijau: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    biru: 'bg-blue-50 text-blue-700 border-blue-200',
    kuning: 'bg-amber-100 text-amber-800 border-amber-200',
    merah: 'bg-red-100 text-red-700 border-red-200',
    ungu: 'bg-purple-100 text-purple-700 border-purple-200',
    abu: 'bg-slate-100 text-slate-700 border-slate-200',
};

const STATUS_MAP: Record<StatusModule, Record<string, StatusDefinition>> = {
    surat: {
        diajukan: { label: 'Diajukan', tone: 'biru' },
        perlu_perbaikan: { label: 'Perlu Perbaikan', tone: 'kuning' },
        diverifikasi: { label: 'Diverifikasi', tone: 'biru' },
        disetujui: { label: 'Disetujui', tone: 'hijau' },
        dicetak: { label: 'Dicetak', tone: 'hijau' },
        siap_diambil: { label: 'Siap Diambil', tone: 'hijau_tebal' },
        diambil: { label: 'Selesai', tone: 'abu' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
        dibatalkan: { label: 'Dibatalkan', tone: 'abu' },
    },
    tarif: {
        draf: { label: 'Draf', tone: 'abu' },
        disetujui: { label: 'Berlaku', tone: 'hijau' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
    },
    pembayaran: {
        'aktif:bayar': { label: 'Lunas', tone: 'hijau' },
        'aktif:keringanan': { label: 'Keringanan', tone: 'ungu' },
        aktif: { label: 'Lunas', tone: 'hijau' },
        lunas: { label: 'Lunas', tone: 'hijau' },
        keringanan: { label: 'Keringanan', tone: 'ungu' },
        dibatalkan: { label: 'Dibatalkan', tone: 'abu' },
    },
    laporan_kas: {
        diajukan: { label: 'Menunggu Persetujuan', tone: 'kuning' },
        terbit: { label: 'Terbit', tone: 'hijau' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
    },
    pengaduan: {
        diterima: { label: 'Diterima', tone: 'biru' },
        diproses: { label: 'Diproses', tone: 'kuning' },
        selesai: { label: 'Selesai', tone: 'hijau' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
    },
    peminjaman: {
        diajukan: { label: 'Diajukan', tone: 'biru' },
        disetujui: { label: 'Disetujui', tone: 'hijau' },
        dipinjam: { label: 'Dipinjam', tone: 'kuning' },
        dikembalikan: { label: 'Dikembalikan', tone: 'abu' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
        dibatalkan: { label: 'Dibatalkan', tone: 'abu' },
    },
    perubahan_data: {
        menunggu: { label: 'Menunggu', tone: 'kuning' },
        disetujui: { label: 'Disetujui', tone: 'hijau' },
        ditolak: { label: 'Ditolak', tone: 'merah' },
    },
    bansos: {
        diusulkan: { label: 'Diusulkan', tone: 'biru' },
        layak: { label: 'Layak', tone: 'hijau' },
        tidak_layak: { label: 'Tidak Layak', tone: 'abu' },
        penerima: { label: 'Penerima', tone: 'hijau_tebal' },
    },
    kk: {
        aktif: { label: 'Aktif', tone: 'hijau' },
        pindah: { label: 'Pindah', tone: 'abu' },
        nonaktif: { label: 'Nonaktif', tone: 'abu' },
    },
    anggota: {
        aktif: { label: 'Aktif', tone: 'hijau' },
        pindah: { label: 'Pindah', tone: 'abu' },
        meninggal: { label: 'Meninggal', tone: 'abu' },
    },
    whatsapp: {
        queued: { label: 'Mengantre', tone: 'kuning' },
        sent: { label: 'Terkirim', tone: 'hijau' },
        failed: { label: 'Gagal', tone: 'merah' },
    },
    kondisi_barang: {
        baik: { label: 'Baik', tone: 'hijau' },
        rusak_ringan: { label: 'Rusak Ringan', tone: 'kuning' },
        rusak_berat: { label: 'Rusak Berat', tone: 'merah' },
    },
};

export function getStatusMeta(
    module: StatusModule,
    status: string,
    subType?: string | null,
): StatusMeta {
    const entries = STATUS_MAP[module];
    const normalizedStatus = status.trim();
    const compositeKey =
        subType && subType.trim() !== ''
            ? `${normalizedStatus}:${subType.trim()}`
            : null;

    const matched =
        (compositeKey ? entries[compositeKey] : undefined) ??
        entries[normalizedStatus];

    if (matched) {
        return {
            label: matched.label,
            tone: matched.tone,
            className: STATUS_TONE_CLASSES[matched.tone],
        };
    }

    return {
        label: normalizedStatus !== '' ? normalizedStatus : '-',
        tone: 'abu',
        className: STATUS_TONE_CLASSES.abu,
    };
}
