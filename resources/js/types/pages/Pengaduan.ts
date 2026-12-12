import type { Paginated, UploadRules } from '@/types/shared';

export type ComplaintCategory =
    | 'kebersihan'
    | 'keamanan'
    | 'infrastruktur'
    | 'sosial'
    | 'lainnya';

export type ComplaintStatus = 'diterima' | 'diproses' | 'selesai' | 'ditolak';

export interface ComplaintPhotoItem {
    public_id: string;
    url: string;
    original_name: string;
    width: number | null;
    height: number | null;
}

export interface ResidentComplaintListItem {
    public_id: string;
    category: ComplaintCategory;
    title: string;
    location: string;
    status: ComplaintStatus;
    is_public: boolean;
    is_mine: boolean;
    photos_count: number;
    updates_count: number;
    created_at: string | null;
    updated_at: string | null;
}

export interface PengaduanIndexProps {
    complaints: Paginated<ResidentComplaintListItem>;
    categories: ComplaintCategory[];
    statuses: ComplaintStatus[];
    upload_rules: UploadRules;
    filters: {
        tab: 'saya' | 'publik';
        status: 'semua' | ComplaintStatus;
        category: 'semua' | ComplaintCategory;
    };
    can: {
        create: boolean;
    };
}

export interface ResidentComplaintUpdateItem {
    public_id: string;
    from_status: ComplaintStatus;
    to_status: ComplaintStatus;
    response: string;
    actor_label: string;
    photo: ComplaintPhotoItem | null;
    created_at: string | null;
}

export interface PengaduanShowProps {
    complaint: {
        public_id: string;
        category: ComplaintCategory;
        title: string;
        description: string;
        location: string;
        status: ComplaintStatus;
        is_public: boolean;
        is_mine: boolean;
        created_at: string | null;
        updated_at: string | null;
        photos: ComplaintPhotoItem[];
        updates: ResidentComplaintUpdateItem[];
    };
}

export interface PengurusComplaintUpdateItem extends ResidentComplaintUpdateItem {
    actor_name: string;
}

export interface PengurusComplaintRow {
    public_id: string;
    category: ComplaintCategory;
    title: string;
    description: string;
    location: string;
    status: ComplaintStatus;
    is_public: boolean;
    reporter: {
        display_name: string;
        household_public_id: string;
        household_address: string;
    };
    photos: ComplaintPhotoItem[];
    updates: PengurusComplaintUpdateItem[];
    allowed_next_statuses: ComplaintStatus[];
    created_at: string | null;
    updated_at: string | null;
    can: {
        update_status: boolean;
        toggle_public: boolean;
    };
}

export interface PengurusPengaduanIndexProps {
    complaints: Paginated<PengurusComplaintRow>;
    categories: ComplaintCategory[];
    statuses: ComplaintStatus[];
    upload_rules: UploadRules;
    filters: {
        status: 'semua' | ComplaintStatus;
        category: 'semua' | ComplaintCategory;
        visibility: 'semua' | 'publik' | 'privat';
    };
}
