import type { Paginated } from '@/types/shared';

export type DuesRateStatus = 'draf' | 'disetujui' | 'ditolak';
export type DuesPaymentMethod = 'tunai' | 'transfer';
export type DuesPaymentKind = 'bayar' | 'keringanan';
export type DuesPaymentStatus = 'aktif' | 'dibatalkan';

export interface DuesRateItem {
    public_id: string;
    amount: number;
    effective_from: string;
    status: DuesRateStatus;
    proposed_by_name: string;
    approved_by_name: string | null;
    approved_at: string | null;
    decision_note: string | null;
    created_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
        approve: boolean;
        reject: boolean;
    };
}

export interface DuesTypeCurrentRate {
    public_id: string;
    amount: number;
    effective_from: string;
}

export interface DuesTypeRow {
    public_id: string;
    name: string;
    description: string | null;
    is_active: boolean;
    current_rate: DuesTypeCurrentRate | null;
    pending_rates_count: number;
    rates: DuesRateItem[];
    can: {
        update: boolean;
    };
}

export interface PengurusIuranJenisProps {
    dues_types: DuesTypeRow[];
    current_month: string;
    pending_rates_total: number;
    can: {
        create_type: boolean;
        propose_rate: boolean;
    };
}

export interface DuesHouseholdOption {
    public_id: string;
    head_name: string;
    address: string;
    billing_start_month: string;
}

export interface DuesTypeOption {
    public_id: string;
    name: string;
    is_active: boolean;
}

export interface PaymentMonthCell {
    period_month: string;
    status: 'belum' | 'lunas' | 'keringanan';
    rate_amount: number | null;
    selectable: boolean;
}

export interface DuesPaymentRow {
    public_id: string;
    batch_public_id: string;
    household_public_id: string;
    household_head_name: string;
    household_address: string;
    dues_type_public_id: string;
    dues_type_name: string;
    period_month: string;
    paid_on: string;
    method: DuesPaymentMethod;
    kind: DuesPaymentKind;
    amount: number;
    note: string | null;
    status: DuesPaymentStatus;
    recorded_by_name: string;
    is_self_household: boolean;
    voided_by_name: string | null;
    voided_at: string | null;
    void_reason: string | null;
    replaces_payment_public_id: string | null;
    created_at: string | null;
    can: {
        void: boolean;
    };
}

export interface PengurusIuranPembayaranProps {
    payments: Paginated<DuesPaymentRow>;
    households: DuesHouseholdOption[];
    dues_types: DuesTypeOption[];
    month_grid: PaymentMonthCell[];
    today: string;
    current_month: string;
    filters: {
        household: string;
        dues_type: string;
        month: string;
        status: 'semua' | DuesPaymentStatus;
    };
    can: {
        record: boolean;
    };
}
