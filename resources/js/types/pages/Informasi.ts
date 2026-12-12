import type { Paginated, UploadRules } from '../shared';

export type AnnouncementStatus = 'aktif' | 'terjadwal' | 'kedaluwarsa';

export type EmergencyContactCategory =
    | 'puskesmas'
    | 'damkar'
    | 'polisi'
    | 'ambulans'
    | 'lainnya';

export interface AnnouncementCardItem {
    public_id: string;
    title: string;
    excerpt: string;
    image_url: string | null;
    is_pinned: boolean;
    published_at: string;
    expires_at: string | null;
}

export interface UpcomingEventItem {
    public_id: string;
    title: string;
    location: string;
    starts_at: string;
    ends_at: string;
}

export interface BerandaProps {
    announcements: Paginated<AnnouncementCardItem>;
    upcoming_events: UpcomingEventItem[];
    summary: {
        document_attention_count: number;
        upcoming_events_count: number;
    };
}

export interface PengumumanShowProps {
    announcement: {
        public_id: string;
        title: string;
        body_html: string;
        image_url: string | null;
        is_pinned: boolean;
        status: AnnouncementStatus;
        published_at: string;
        expires_at: string | null;
    };
    can: {
        manage: boolean;
    };
}

export interface EventRsvpSummary {
    attending: boolean;
    headcount: number;
}

export interface EventListItem {
    public_id: string;
    title: string;
    location: string;
    starts_at: string;
    ends_at: string;
    has_started: boolean;
    has_ended: boolean;
    my_rsvp: EventRsvpSummary | null;
}

export interface KegiatanIndexProps {
    events: Paginated<EventListItem>;
    calendar_events: UpcomingEventItem[];
    filters: {
        month: string;
        scope: 'mendatang' | 'selesai' | 'semua';
    };
}

export interface EventDocumentationPhotoItem {
    public_id: string;
    url: string;
    original_name: string;
    width: number | null;
    height: number | null;
}

export interface EventDocumentationData {
    public_id: string;
    notes: string | null;
    updated_at: string | null;
    photos: EventDocumentationPhotoItem[];
}

export interface KegiatanShowProps {
    event: {
        public_id: string;
        title: string;
        description: string | null;
        location: string;
        starts_at: string;
        ends_at: string;
        has_started: boolean;
        has_ended: boolean;
    };
    my_rsvp: {
        attending: boolean;
        headcount: number;
        updated_at: string | null;
    } | null;
    max_headcount: number;
    documentation: EventDocumentationData | null;
    upload_rules: UploadRules;
    can: {
        rsvp: boolean;
        view_recap: boolean;
        manage_documentation: boolean;
    };
}

export interface EmergencyContactItem {
    public_id: string;
    category: EmergencyContactCategory;
    name: string;
    phone: string;
    phone_href: string | null;
    whatsapp_href: string | null;
    address: string | null;
    sort_order: number;
}

export interface CategoryOption {
    value: EmergencyContactCategory;
    label: string;
}

export interface KontakDaruratIndexProps {
    contacts: EmergencyContactItem[];
    categories: CategoryOption[];
    filters: {
        category: 'semua' | EmergencyContactCategory;
    };
}

export interface StatisticCell {
    count: number | null;
    display: string;
    is_suppressed: boolean;
}

export interface StatisticBucket extends StatisticCell {
    key: string;
    label: string;
}

export interface PopulationStatisticsData {
    generated_at: string;
    suppression_threshold: number;
    total_households: StatisticCell;
    total_residents: StatisticCell;
    gender: StatisticBucket[];
    age_groups: StatisticBucket[];
    residency: StatisticBucket[];
}

export interface StatistikIndexProps {
    statistics: PopulationStatisticsData;
}

export interface PengurusAnnouncementRow {
    public_id: string;
    title: string;
    body_html: string;
    image_url: string | null;
    is_pinned: boolean;
    status: AnnouncementStatus;
    published_at: string;
    expires_at: string | null;
    created_by_name: string;
    updated_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
    };
}

export interface PengurusInformasiPengumumanProps {
    announcements: Paginated<PengurusAnnouncementRow>;
    filters: {
        status: 'semua' | AnnouncementStatus;
        q: string;
    };
    upload_rules: UploadRules;
    can: {
        create: boolean;
    };
}

export interface PengurusEventRow {
    public_id: string;
    title: string;
    description: string | null;
    location: string;
    starts_at: string;
    ends_at: string;
    has_started: boolean;
    has_ended: boolean;
    attending_households_count: number;
    not_attending_households_count: number;
    total_headcount: number;
    can: {
        update: boolean;
        delete: boolean;
        view_recap: boolean;
    };
}

export interface PengurusInformasiKegiatanProps {
    events: Paginated<PengurusEventRow>;
    filters: {
        scope: 'semua' | 'mendatang' | 'selesai';
    };
    can: {
        create: boolean;
    };
}

export interface EventRsvpRecapRow {
    household_public_id: string;
    head_name: string;
    address: string;
    attending: boolean;
    headcount: number;
    updated_at: string | null;
}

export interface PengurusInformasiKegiatanKehadiranProps {
    event: {
        public_id: string;
        title: string;
        location: string;
        starts_at: string;
        ends_at: string;
        has_started: boolean;
        has_ended: boolean;
    };
    summary: {
        attending_households: number;
        not_attending_households: number;
        total_headcount: number;
        total_responses: number;
    };
    rsvps: EventRsvpRecapRow[];
}

export interface PengurusEmergencyContactRow extends EmergencyContactItem {
    can: {
        update: boolean;
        delete: boolean;
    };
}

export interface PengurusInformasiKontakDaruratProps {
    contacts: PengurusEmergencyContactRow[];
    categories: CategoryOption[];
    filters: {
        category: 'semua' | EmergencyContactCategory;
    };
    can: {
        create: boolean;
    };
}
