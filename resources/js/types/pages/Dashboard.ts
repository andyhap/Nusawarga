import type { PopulationStatisticsData } from './Informasi';
import type { CashPostBalance } from './Keuangan';

export interface DashboardPendingApprovals {
    documents: number;
    dues_rates: number;
    cash_reports: number;
    total: number;
}

export interface DashboardDuesCompliance {
    eligible_households: number;
    paid_households: number;
    paid_percentage: number;
}

export interface DashboardArrearsSummary {
    total_amount: number;
    total_months: number;
    households_with_arrears: number;
    as_of_month: string;
}

export interface PengurusDashboardProps {
    pending_approvals: DashboardPendingApprovals;
    documents: {
        status_counts: Record<string, number>;
    };
    finance: {
        current_month: string;
        cash_balance: number;
        cash_by_post: CashPostBalance[];
        dues_compliance: DashboardDuesCompliance;
        arrears: DashboardArrearsSummary;
    };
    statistics: PopulationStatisticsData;
}
