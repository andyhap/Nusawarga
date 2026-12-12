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

export type ResidentDuesMonthStatus =
    | 'belum'
    | 'lunas'
    | 'keringanan'
    | 'tidak_ditagih';

export interface ResidentDuesMonthItem {
    period_month: string;
    status: ResidentDuesMonthStatus;
    amount: number | null;
    paid_on: string | null;
}

export interface ResidentDuesTypeCard {
    public_id: string;
    name: string;
    description: string | null;
    current_rate_amount: number | null;
    arrears_months_count: number;
    arrears_amount: number;
    months: ResidentDuesMonthItem[];
}

export interface IuranIndexProps {
    household: {
        public_id: string;
        head_name: string;
        address: string;
        billing_start_month: string;
    } | null;
    year: number;
    available_years: number[];
    current_month: string;
    summary: {
        total_arrears_months: number;
        total_arrears_amount: number;
        is_up_to_date: boolean;
    };
    dues_types: ResidentDuesTypeCard[];
}

export interface ArrearsByTypeItem {
    dues_type_public_id: string;
    dues_type_name: string;
    unpaid_months: string[];
    unpaid_count: number;
    arrears_amount: number;
}

export interface HouseholdArrearsRow {
    household_public_id: string;
    head_name: string;
    address: string;
    billing_start_month: string;
    total_arrears_months: number;
    total_arrears_amount: number;
    has_self_recorded_payment: boolean;
    by_type: ArrearsByTypeItem[];
    can: {
        record_payment: boolean;
        update_billing_start: boolean;
    };
}

export interface PengurusIuranTunggakanProps {
    summary: {
        total_households: number;
        households_with_arrears: number;
        households_up_to_date: number;
        total_arrears_amount: number;
        total_arrears_months: number;
        as_of_month: string;
    };
    rows: Paginated<HouseholdArrearsRow>;
    dues_types: DuesTypeOption[];
    filters: {
        dues_type: string;
        status: 'semua' | 'menunggak' | 'lunas';
        q: string;
    };
    can: {
        record_payment: boolean;
    };
}
