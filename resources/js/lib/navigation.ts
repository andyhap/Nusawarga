import {
    AlertCircle,
    Banknote,
    BarChart2,
    BookOpen,
    Boxes,
    CalendarDays,
    Coins,
    FileBarChart,
    FileCheck,
    FileCog,
    FileSpreadsheet,
    FileText,
    FolderKanban,
    HeartHandshake,
    Home,
    Inbox,
    LayoutDashboard,
    Megaphone,
    MessageCircle,
    MessageSquareWarning,
    Package,
    PhoneCall,
    PieChart,
    ShieldCheck,
    UserCheck,
    UserCog,
    Users,
    Wallet,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import type { SharedProps } from '@/types/shared';

export type NavCountKey = Exclude<
    keyof SharedProps['counts'],
    'notifikasi_belum_dibaca'
>;

export interface NavItemDefinition {
    title: string;
    href: string;
    icon: LucideIcon;
    mobileShort?: string;
    matchPrefixes?: readonly string[];
    countKey?: NavCountKey;
}

export interface PengurusNavItemDefinition extends NavItemDefinition {
    key: string;
}

export interface NavGroupDefinition {
    id: 'utama' | 'lainnya' | 'pengurus';
    label: string;
    items: readonly NavItemDefinition[];
}

export const UTAMA_NAV_ITEMS: readonly NavItemDefinition[] = [
    {
        title: 'Beranda',
        mobileShort: 'Beranda',
        href: '/',
        icon: Home,
    },
    {
        title: 'Surat Saya',
        mobileShort: 'Surat',
        href: '/surat',
        icon: FileText,
        matchPrefixes: ['/surat'],
    },
    {
        title: 'Iuran Saya',
        mobileShort: 'Iuran',
        href: '/iuran',
        icon: Wallet,
        matchPrefixes: ['/iuran'],
    },
    {
        title: 'Keluarga Saya',
        mobileShort: 'Keluarga',
        href: '/keluarga',
        icon: Users,
        matchPrefixes: ['/keluarga'],
    },
];

export const LAINNYA_NAV_ITEMS: readonly NavItemDefinition[] = [
    {
        title: 'Kegiatan',
        href: '/kegiatan',
        icon: CalendarDays,
        matchPrefixes: ['/kegiatan'],
    },
    {
        title: 'Laporan Kas',
        href: '/laporan-kas',
        icon: PieChart,
        matchPrefixes: ['/laporan-kas'],
    },
    {
        title: 'Pengaduan',
        href: '/pengaduan',
        icon: MessageSquareWarning,
        matchPrefixes: ['/pengaduan'],
    },
    {
        title: 'Inventaris',
        href: '/inventaris',
        icon: Package,
        matchPrefixes: ['/inventaris'],
    },
    {
        title: 'Statistik',
        href: '/statistik',
        icon: BarChart2,
        matchPrefixes: ['/statistik'],
    },
    {
        title: 'Kontak Darurat',
        href: '/kontak-darurat',
        icon: PhoneCall,
        matchPrefixes: ['/kontak-darurat'],
    },
];

export const PENGURUS_NAV_ITEMS: readonly PengurusNavItemDefinition[] = [
    {
        key: 'dashboard',
        title: 'Dashboard',
        href: '/pengurus/dashboard',
        icon: LayoutDashboard,
    },
    {
        key: 'surat.antrian',
        title: 'Pengajuan Surat',
        href: '/pengurus/surat',
        icon: FileCheck,
        countKey: 'surat_perlu_tindakan',
    },
    {
        key: 'surat.jenis',
        title: 'Jenis & Pengaturan Surat',
        href: '/pengurus/jenis-surat',
        icon: FileCog,
    },
    {
        key: 'whatsapp.log',
        title: 'Log WhatsApp',
        href: '/pengurus/whatsapp',
        icon: MessageCircle,
    },
    {
        key: 'warga.kk',
        title: 'Data KK',
        href: '/pengurus/kk',
        icon: FolderKanban,
        matchPrefixes: ['/pengurus/kk'],
    },
    {
        key: 'warga.perubahan',
        title: 'Pengajuan Perubahan',
        href: '/pengurus/perubahan',
        icon: UserCheck,
        countKey: 'perubahan_menunggu',
    },
    {
        key: 'warga.impor',
        title: 'Impor Data',
        href: '/pengurus/impor',
        icon: FileSpreadsheet,
    },
    {
        key: 'iuran.pembayaran',
        title: 'Catat Pembayaran',
        href: '/pengurus/iuran/pembayaran',
        icon: Banknote,
    },
    {
        key: 'iuran.tunggakan',
        title: 'Rekap Tunggakan',
        href: '/pengurus/iuran/tunggakan',
        icon: AlertCircle,
    },
    {
        key: 'iuran.jenis',
        title: 'Jenis Iuran & Tarif',
        href: '/pengurus/iuran/jenis',
        icon: Coins,
        countKey: 'tarif_menunggu',
    },
    {
        key: 'kas.buku',
        title: 'Buku Kas',
        href: '/pengurus/kas',
        icon: BookOpen,
    },
    {
        key: 'kas.laporan',
        title: 'Laporan Kas Bulanan',
        href: '/pengurus/laporan-kas',
        icon: FileBarChart,
        countKey: 'laporan_kas_menunggu',
    },
    {
        key: 'bansos',
        title: 'Bansos',
        href: '/pengurus/bansos/program',
        icon: HeartHandshake,
        matchPrefixes: ['/pengurus/bansos'],
    },
    {
        key: 'informasi.kelola',
        title: 'Pengumuman, Kegiatan & Kontak',
        href: '/pengurus/pengumuman',
        icon: Megaphone,
        matchPrefixes: [
            '/pengurus/pengumuman',
            '/pengurus/kegiatan',
            '/pengurus/kontak-darurat',
        ],
    },
    {
        key: 'pengaduan.antrian',
        title: 'Pengaduan Masuk',
        href: '/pengurus/pengaduan',
        icon: Inbox,
    },
    {
        key: 'inventaris.kelola',
        title: 'Inventaris & Peminjaman',
        href: '/pengurus/inventaris',
        icon: Boxes,
        countKey: 'peminjaman_menunggu',
        matchPrefixes: ['/pengurus/inventaris', '/pengurus/peminjaman'],
    },
    {
        key: 'akun.kelola',
        title: 'Akun Warga',
        href: '/pengurus/akun',
        icon: UserCog,
    },
    {
        key: 'audit',
        title: 'Audit Log',
        href: '/pengurus/audit',
        icon: ShieldCheck,
    },
];

function normalizePath(url: string): string {
    const pathname = url.split('#')[0]?.split('?')[0] ?? '/';
    if (pathname === '' || pathname === '/') {
        return '/';
    }
    return pathname.endsWith('/') ? pathname.slice(0, -1) : pathname;
}

export function isNavActive(
    currentUrl: string,
    item: Pick<NavItemDefinition, 'href' | 'matchPrefixes'>,
): boolean {
    let rawPath = currentUrl;
    if (currentUrl.startsWith('http')) {
        try {
            rawPath = new URL(currentUrl).pathname;
        } catch {
            return false;
        }
    }

    const currentPath = normalizePath(rawPath);
    const prefixes = item.matchPrefixes?.length
        ? item.matchPrefixes
        : [item.href];

    return prefixes.some((prefix) => {
        const normalizedPrefix = normalizePath(prefix);
        if (normalizedPrefix === '/') {
            return currentPath === '/';
        }

        return (
            currentPath === normalizedPrefix ||
            currentPath.startsWith(`${normalizedPrefix}/`)
        );
    });
}

export function getPengurusNavItems(
    nav: SharedProps['nav'] | undefined,
): PengurusNavItemDefinition[] {
    if (!nav?.pengurus) {
        return [];
    }

    const allowedKeys = new Set(nav.items ?? []);

    return PENGURUS_NAV_ITEMS.filter((item) => allowedKeys.has(item.key));
}

export function getNavItemCount(
    item: NavItemDefinition,
    counts: SharedProps['counts'] | undefined,
): number {
    if (!item.countKey || !counts) {
        return 0;
    }

    const count = counts[item.countKey];
    return typeof count === 'number' && count > 0 ? count : 0;
}

export function getPengurusPendingTotal(
    pengurusItems: readonly PengurusNavItemDefinition[],
    counts: SharedProps['counts'] | undefined,
): number {
    return pengurusItems.reduce(
        (total, item) => total + getNavItemCount(item, counts),
        0,
    );
}
