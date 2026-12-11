import type { Paginated, Role } from '@/types/shared';

export interface AuthLoginProps {
    status: string | null;
}

export interface AkunKataSandiProps {
    must_change_password: boolean;
    min_password_length: number;
    max_password_bytes: number;
}

export interface AccountRow {
    public_id: string;
    username: string;
    display_name: string;
    roles: Role[];
    is_active: boolean;
    must_change_password: boolean;
    last_login_at: string | null;
    can: {
        update: boolean;
        reset_password: boolean;
        deactivate: boolean;
        manage_roles: boolean;
    };
}

export interface PengurusAkunIndexProps {
    accounts: Paginated<AccountRow>;
    filters: {
        q: string;
        status: 'semua' | 'aktif' | 'nonaktif';
    };
    assignable_roles: ('sekretaris' | 'bendahara')[];
    current_ketua: {
        public_id: string;
        username: string;
        display_name: string;
    } | null;
    can: {
        create: boolean;
        handover_ketua: boolean;
    };
}

export interface NotificationItem {
    id: string;
    kind: string;
    title: string;
    body: string;
    url: string | null;
    related_type: string | null;
    related_public_id: string | null;
    status: string | null;
    is_read: boolean;
    read_at: string | null;
    created_at: string;
}

export interface AkunNotifikasiProps {
    notifications: Paginated<NotificationItem>;
    filters: {
        status: 'semua' | 'belum_dibaca';
    };
    unread_count: number;
    can: {
        mark_all_read: boolean;
    };
}
