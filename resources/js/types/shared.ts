export interface MaskedIdentifier {
    last4: string;
    masked: string;
}

export interface Paginated<T> {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    links: {
        prev: string | null;
        next: string | null;
    };
}

export type Role = 'warga' | 'sekretaris' | 'bendahara' | 'ketua';

export interface UploadRules {
    max_files: number;
    max_kb: number;
    mimes: string[];
}

export interface TimelineItem {
    action: string;
    from_status: string | null;
    to_status: string | null;
    actor_label: string;
    note: string | null;
    at: string;
}

export interface AuthUser {
    public_id: string;
    username: string;
    display_name: string;
    roles: Role[];
    must_change_password: boolean;
}

export interface SharedProps {
    app: {
        name: string;
        rt_label: string;
    };
    auth: {
        user: AuthUser | null;
    };
    nav: {
        pengurus: boolean;
        items: string[];
    };
    counts: {
        notifikasi_belum_dibaca: number;
        surat_perlu_tindakan?: number;
        perubahan_menunggu?: number;
        peminjaman_menunggu?: number;
        laporan_kas_menunggu?: number;
        tarif_menunggu?: number;
    };
    flash: {
        success: string | null;
        error: string | null;
        secret?: string | null;
    };
    errors: Record<string, string>;
}

export type StatusModule =
    | 'surat'
    | 'tarif'
    | 'pembayaran'
    | 'laporan_kas'
    | 'pengaduan'
    | 'peminjaman'
    | 'perubahan_data'
    | 'bansos'
    | 'kk'
    | 'anggota'
    | 'whatsapp'
    | 'kondisi_barang';

export interface DataTableColumn {
    key: string;
    label: string;
    align?: 'left' | 'center' | 'right';
    class?: string;
    headerClass?: string;
    hideOnMobile?: boolean;
}

export interface RichTextPlaceholder {
    key: string;
    label: string;
}

export interface ExistingUploadFile {
    id: string;
    name: string;
    sizeLabel?: string;
    url?: string;
}
