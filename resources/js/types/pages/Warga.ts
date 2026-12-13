import type { MaskedIdentifier, Paginated } from '@/types/shared';

export type HouseholdStatus = 'aktif' | 'pindah' | 'nonaktif';
export type ResidencyStatus = 'tetap' | 'pendatang';
export type Gender = 'L' | 'P';
export type Religion =
    | 'islam'
    | 'kristen'
    | 'katolik'
    | 'hindu'
    | 'buddha'
    | 'konghucu'
    | 'kepercayaan';
export type MaritalStatus =
    | 'belum_kawin'
    | 'kawin'
    | 'cerai_hidup'
    | 'cerai_mati';
export type Citizenship = 'WNI' | 'WNA';
export type BloodType = 'A' | 'B' | 'AB' | 'O' | '-';
export type FamilyRelationship =
    | 'kepala_keluarga'
    | 'suami'
    | 'istri'
    | 'anak'
    | 'menantu'
    | 'cucu'
    | 'orang_tua'
    | 'mertua'
    | 'famili_lain'
    | 'lainnya';
export type ResidentStatus = 'aktif' | 'pindah' | 'meninggal';
export type DataChangeRequestStatus = 'menunggu' | 'disetujui' | 'ditolak';
export type HouseholdAllowlistField = 'address' | 'whatsapp_number';
export type ResidentAllowlistField =
    | 'education'
    | 'occupation'
    | 'marital_status'
    | 'blood_type';
export type PopulationEventType =
    | 'lahir'
    | 'meninggal'
    | 'pindah_masuk'
    | 'pindah_keluar'
    | 'pindah_kk'
    | 'ganti_kepala';

export interface PopulationEventItem {
    id: number;
    type: PopulationEventType;
    occurred_on: string;
    resident_public_id: string;
    resident_name: string;
    from_household_public_id: string | null;
    to_household_public_id: string | null;
    note: string | null;
    recorded_by_username: string | null;
    created_at: string;
}

export interface ResidentItem {
    public_id: string;
    nik: MaskedIdentifier;
    full_name: string;
    birth_place: string;
    birth_date: string;
    gender: Gender;
    religion: Religion;
    marital_status: MaritalStatus;
    education: string;
    occupation: string;
    citizenship: Citizenship;
    blood_type: BloodType;
    family_relationship: FamilyRelationship;
    father_name: string;
    mother_name: string;
    status: ResidentStatus;
    status_changed_on: string | null;
    can: {
        update: boolean;
        mutate: boolean;
        reveal_nik: boolean;
    };
}

export interface HouseholdDetail {
    public_id: string;
    kk_number: MaskedIdentifier;
    address: string;
    rt: string;
    rw: string;
    village: string;
    district: string;
    regency: string;
    province: string;
    postal_code: string | null;
    residency_status: ResidencyStatus;
    whatsapp_number: string | null;
    registered_on: string;
    billing_start_month: string;
    status: HouseholdStatus;
    account: {
        public_id: string;
        username: string;
        is_active: boolean;
        has_pengurus_role: boolean;
        is_ketua: boolean;
    } | null;
}

export interface DataChangeRequestItem {
    public_id: string;
    scope: 'household' | 'resident';
    resident_public_id: string | null;
    resident_name: string | null;
    changes: Record<string, string | null>;
    current_values: Record<string, string | null>;
    note: string | null;
    status: DataChangeRequestStatus;
    review_note: string | null;
    reviewed_at: string | null;
    created_at: string;
}

export interface KeluargaShowProps {
    household: HouseholdDetail | null;
    residents: ResidentItem[];
    change_requests: DataChangeRequestItem[];
    allowlist: {
        household: HouseholdAllowlistField[];
        resident: ResidentAllowlistField[];
    };
    pending_targets: {
        household: boolean;
        resident_public_ids: string[];
    };
    can: {
        reveal_kk: boolean;
        submit_change_request: boolean;
    };
}

export interface PengurusDataChangeRequestRow {
    public_id: string;
    scope: 'household' | 'resident';
    household_public_id: string;
    household_head_name: string | null;
    household_address: string;
    resident_public_id: string | null;
    resident_name: string | null;
    requested_by_username: string;
    changes: Record<string, string | null>;
    current_values: Record<string, string | null>;
    note: string | null;
    status: DataChangeRequestStatus;
    reviewed_by_username: string | null;
    reviewed_at: string | null;
    review_note: string | null;
    created_at: string;
    is_own_household: boolean;
    can: {
        decide: boolean;
    };
}

export interface PengurusPerubahanIndexProps {
    requests: Paginated<PengurusDataChangeRequestRow>;
    filters: {
        status: 'semua' | DataChangeRequestStatus;
    };
}

export interface HouseholdListRow {
    public_id: string;
    head_name: string | null;
    address: string;
    status: HouseholdStatus;
    kk_number?: MaskedIdentifier;
    residency_status?: ResidencyStatus;
    whatsapp_number?: string | null;
    active_members_count?: number;
    username?: string | null;
    can: {
        view_detail: boolean;
    };
}

export interface HouseholdAddressDefaults {
    rt: string | null;
    rw: string | null;
    village: string | null;
    district: string | null;
    regency: string | null;
    province: string | null;
    postal_code: string | null;
}

export interface PengurusKkIndexProps {
    households: Paginated<HouseholdListRow>;
    compact_mode: boolean;
    household_defaults: HouseholdAddressDefaults;
    filters: {
        q: string;
        status: 'semua' | HouseholdStatus;
    };
    identity_search: {
        performed: boolean;
        matched_by: 'kk_number' | 'nik' | null;
    };
    can: {
        create: boolean;
        search_identity: boolean;
    };
}

export interface HouseholdDuesArrearsByType {
    dues_type_public_id: string;
    dues_type_name: string;
    unpaid_months: string[];
    unpaid_count: number;
    arrears_amount: number;
}

export interface PengurusKkShowProps {
    household: HouseholdDetail;
    residents: ResidentItem[];
    population_events: PopulationEventItem[];
    dues_summary: {
        billing_start_month: string;
        as_of_month: string;
        total_arrears_months: number;
        total_arrears_amount: number;
        by_type: HouseholdDuesArrearsByType[];
    };
    can: {
        update_household: boolean;
        create_resident: boolean;
        record_mutation: boolean;
        transfer_account: boolean;
        reveal_kk: boolean;
        update_billing_start: boolean;
    };
}

export interface ResidentImportRowError {
    row_number: number;
    kk_masked: string | null;
    nik_masked: string | null;
    full_name: string | null;
    messages: string[];
}

export interface ResidentImportValidationPayload {
    valid: boolean;
    batch_public_id: string | null;
    original_filename: string;
    summary: {
        total_rows: number;
        valid_rows: number;
        error_rows: number;
        households_count: number;
        residents_count: number;
    };
    file_errors: string[];
    row_errors: ResidentImportRowError[];
}

export interface ResidentImportCommitResult {
    batch_public_id: string;
    original_filename: string;
    households_count: number;
    residents_count: number;
    accounts_count: number;
    credential_download_url: string;
    credential_expires_at: string;
}

export interface ResidentImportBatchSummary {
    public_id: string;
    original_filename: string;
    households_count: number;
    residents_count: number;
    committed_at: string | null;
    credential_status: 'tersedia' | 'diunduh' | 'kedaluwarsa';
}

export interface PengurusImporIndexProps {
    limits: {
        max_file_mb: number;
        max_rows: number;
        credential_ttl_minutes: number;
        allowed_extensions: string[];
    };
    columns: string[];
    template_url: string;
    validation: ResidentImportValidationPayload | null;
    import_result: ResidentImportCommitResult | null;
    recent_batches: ResidentImportBatchSummary[];
}
