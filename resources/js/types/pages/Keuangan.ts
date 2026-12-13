import type { Paginated, UploadRules } from '@/types/shared';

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
        view_household: boolean;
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

export type CashDirection = 'masuk' | 'keluar';
export type CashEntrySource = 'iuran' | 'manual' | 'pembalik';
export type CashReportStatus = 'diajukan' | 'terbit' | 'ditolak';

export interface CashPostBalance {
    dues_type_public_id: string | null;
    name: string;
    balance: number;
}

export interface CashEntryRow {
    public_id: string;
    entry_date: string;
    direction: CashDirection;
    amount: number;
    running_balance: number;
    post_public_id: string | null;
    post_name: string;
    category_public_id: string | null;
    category_name: string | null;
    description: string;
    source: CashEntrySource;
    receipt_url: string | null;
    recorded_by_name: string;
    created_at: string;
    can: {
        reverse: boolean;
    };
}

export interface CashCategoryOption {
    public_id: string;
    name: string;
    direction: CashDirection;
}

export interface CashPostOption {
    public_id: string | null;
    name: string;
}

export interface PengurusKasIndexProps {
    balances: {
        total_balance: number;
        by_post: CashPostBalance[];
    };
    month_summary: {
        month: string;
        opening_balance: number;
        closing_balance: number;
        is_locked: boolean;
    };
    entries: Paginated<CashEntryRow>;
    categories: CashCategoryOption[];
    posts: CashPostOption[];
    upload_rules: UploadRules;
    today: string;
    filters: {
        month: string;
        post: string;
        direction: 'semua' | CashDirection;
        category: string;
    };
    can: {
        create: boolean;
    };
}

export interface CashReportSnapshot {
    opening_balance: number;
    total_in: number;
    total_out: number;
    closing_balance: number;
    by_post: {
        dues_type_public_id: string | null;
        name: string;
        total_in: number;
        total_out: number;
        net: number;
    }[];
    by_category: {
        category_public_id: string | null;
        name: string;
        direction: CashDirection;
        total: number;
    }[];
    dues_compliance: {
        eligible_households: number;
        paid_households: number;
        paid_percentage: number;
    };
}

export interface PengurusCashReportRow {
    public_id: string;
    period_month: string;
    status: CashReportStatus;
    snapshot: CashReportSnapshot;
    submitted_by_name: string;
    submitted_at: string;
    approved_by_name: string | null;
    approved_at: string | null;
    rejection_note: string | null;
    can: {
        resubmit: boolean;
        approve: boolean;
        reject: boolean;
    };
}

export interface PengurusLaporanKasIndexProps {
    reports: PengurusCashReportRow[];
    next_submittable: {
        period_month: string;
        snapshot: CashReportSnapshot;
        can_submit: boolean;
    } | null;
    current_month: string;
    can: {
        submit: boolean;
    };
}

export interface ResidentCashReportListItem {
    public_id: string;
    period_month: string;
    opening_balance: number;
    total_in: number;
    total_out: number;
    closing_balance: number;
    paid_percentage: number;
    published_at: string | null;
}

export interface LaporanKasIndexProps {
    reports: Paginated<ResidentCashReportListItem>;
}

export interface LaporanKasShowProps {
    report: {
        public_id: string;
        period_month: string;
        published_at: string | null;
        snapshot: CashReportSnapshot;
    };
}
