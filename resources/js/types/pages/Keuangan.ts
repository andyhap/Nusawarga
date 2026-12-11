export type DuesRateStatus = 'draf' | 'disetujui' | 'ditolak';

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
