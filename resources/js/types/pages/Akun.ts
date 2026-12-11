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
