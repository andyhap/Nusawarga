import type { Paginated } from '../shared';

export type BansosStatus = 'diusulkan' | 'layak' | 'tidak_layak' | 'penerima';

export interface BansosCriterionItem {
    public_id: string;
    label: string;
    sort_order: number;
    is_active: boolean;
}

export interface BansosStatusCounts {
    diusulkan: number;
    layak: number;
    tidak_layak: number;
    penerima: number;
    total: number;
}

export interface BansosProgramRow {
    public_id: string;
    name: string;
    description: string | null;
    is_active: boolean;
    active_criteria_count: number;
    criteria: BansosCriterionItem[];
    status_counts: BansosStatusCounts;
    updated_at: string;
    can: {
        update: boolean;
        view_eligibility: boolean;
    };
}

export interface PengurusBansosProgramProps {
    programs: BansosProgramRow[];
    report_url: string;
    can: {
        create: boolean;
        download_report: boolean;
    };
}

export interface BansosCriterionCheckItem {
    criterion_public_id: string;
    label: string;
    is_active: boolean;
    is_met: boolean;
}

export interface HouseholdBansosRow {
    public_id: string;
    household_public_id: string;
    head_name: string;
    kk_number_masked: string;
    address: string;
    status: BansosStatus;
    note: string | null;
    met_criteria_count: number;
    total_active_criteria: number;
    criteria_checks: BansosCriterionCheckItem[];
    decided_by_name: string;
    decided_at: string;
    can: {
        update: boolean;
    };
}

export interface BansosHouseholdOption {
    public_id: string;
    head_name: string;
    kk_number_masked: string;
    address: string;
    has_record: boolean;
}

export interface PengurusBansosKelayakanProps {
    program: {
        public_id: string;
        name: string;
        description: string | null;
        is_active: boolean;
        criteria: BansosCriterionItem[];
    };
    entries: Paginated<HouseholdBansosRow>;
    household_options: BansosHouseholdOption[];
    filters: {
        status: 'semua' | BansosStatus;
        q: string;
    };
    status_counts: BansosStatusCounts;
    report_url: string;
    can: {
        manage_eligibility: boolean;
        download_report: boolean;
    };
}
