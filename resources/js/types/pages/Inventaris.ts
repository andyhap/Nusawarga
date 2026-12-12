import type { Paginated } from '@/types/shared';

export type InventoryCondition = 'baik' | 'rusak_ringan' | 'rusak_berat';

export type InventoryLoanStatus =
    | 'diajukan'
    | 'disetujui'
    | 'ditolak'
    | 'dibatalkan'
    | 'dipinjam'
    | 'dikembalikan';

export interface ResidentInventoryItem {
    public_id: string;
    name: string;
    description: string | null;
    total_units: number;
    condition: InventoryCondition;
    booked_units: number;
    available_units: number;
}

export interface ResidentInventoryLoanItem {
    public_id: string;
    item_public_id: string;
    item_name: string;
    quantity: number;
    start_date: string;
    end_date: string;
    purpose: string;
    status: InventoryLoanStatus;
    decision_note: string | null;
    borrowed_at: string | null;
    returned_at: string | null;
    return_condition: InventoryCondition | null;
    return_note: string | null;
    created_at: string | null;
    can: {
        cancel: boolean;
    };
}

export interface InventarisIndexProps {
    items: Paginated<ResidentInventoryItem>;
    my_loans: Paginated<ResidentInventoryLoanItem>;
    conditions: InventoryCondition[];
    statuses: InventoryLoanStatus[];
    filters: {
        tab: 'katalog' | 'peminjaman';
        q: string;
        start_date: string;
        end_date: string;
    };
    can: {
        borrow: boolean;
    };
}

export interface InventoryScheduleItem {
    start_date: string;
    end_date: string;
    quantity: number;
    status: InventoryLoanStatus;
}

export interface InventarisShowProps {
    item: ResidentInventoryItem;
    filters: {
        start_date: string;
        end_date: string;
    };
    booked_schedules: InventoryScheduleItem[];
    can: {
        borrow: boolean;
    };
}

export interface PengurusInventoryItemRow {
    public_id: string;
    name: string;
    description: string | null;
    total_units: number;
    condition: InventoryCondition;
    is_active: boolean;
    active_loans_count: number;
    updated_at: string | null;
    can: {
        update: boolean;
    };
}

export interface PengurusInventoryLoanRow {
    public_id: string;
    item_public_id: string;
    item_name: string;
    item_total_units: number;
    borrower: {
        household_public_id: string;
        head_name: string;
        address: string;
    };
    quantity: number;
    start_date: string;
    end_date: string;
    purpose: string;
    status: InventoryLoanStatus;
    decided_by_name: string | null;
    decided_at: string | null;
    decision_note: string | null;
    borrowed_at: string | null;
    returned_at: string | null;
    return_condition: InventoryCondition | null;
    return_note: string | null;
    created_at: string | null;
    can: {
        approve: boolean;
        reject: boolean;
        cancel: boolean;
        mark_borrowed: boolean;
        mark_returned: boolean;
    };
}

export interface PengurusInventarisIndexProps {
    items: Paginated<PengurusInventoryItemRow>;
    loans: Paginated<PengurusInventoryLoanRow>;
    conditions: InventoryCondition[];
    statuses: InventoryLoanStatus[];
    filters: {
        tab: 'peminjaman' | 'barang';
        status: 'semua' | InventoryLoanStatus;
        q: string;
    };
    can: {
        create_item: boolean;
    };
}
