import type { Paginated } from '@/types/shared';

export interface AuditLogRow {
    id: number;
    occurred_at: string;
    actor_label: string | null;
    actor_public_id: string | null;
    action: string;
    module: string;
    subject_type: string | null;
    subject_id: string | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    ip: string | null;
    user_agent: string | null;
}

export interface PengurusAuditIndexProps {
    logs: Paginated<AuditLogRow>;
    filters: {
        date_from: string;
        date_to: string;
        module: string;
        actor: string;
    };
    available_modules: string[];
}
