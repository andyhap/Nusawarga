import type {
    MaskedIdentifier,
    Paginated,
    TimelineItem,
    UploadRules,
} from '../shared';

export type AttachmentPolicy = 'none' | 'optional' | 'required';

export type DocumentFieldInputType =
    | 'text'
    | 'textarea'
    | 'date'
    | 'number'
    | 'select';

export type PlaceholderGroup = 'pemohon' | 'kk' | 'pengajuan' | 'meta';

export interface DocumentTypeListItem {
    public_id: string;
    code: string;
    name: string;
    description: string | null;
    attachment_policy: AttachmentPolicy;
    is_active: boolean;
    fields_count: number;
    current_template_version: number | null;
    updated_at: string | null;
    can: {
        update: boolean;
        toggle_status: boolean;
    };
}

export interface DocumentSettings {
    letter_number_format: string;
    rt_name: string;
    rw_name: string;
    kelurahan_name: string;
    kecamatan_name: string;
    kabupaten_name: string;
    letterhead_address: string;
    pickup_instructions: string;
}

export interface LetterheadSettings {
    rt_name: string;
    rw_name: string;
    kelurahan_name: string;
    kecamatan_name: string;
    kabupaten_name: string;
    letterhead_address: string;
}

export interface LetterNumberTokenInfo {
    token: string;
    description: string;
    example: string;
}

export interface PengurusJenisSuratIndexProps {
    document_types: Paginated<DocumentTypeListItem>;
    filters: {
        q: string;
        status: 'semua' | 'aktif' | 'nonaktif';
    };
    settings: DocumentSettings;
    letter_number_preview: string;
    letter_number_tokens: LetterNumberTokenInfo[];
    attachment_policies: AttachmentPolicy[];
    can: {
        create: boolean;
        update_settings: boolean;
    };
}

export interface DocumentTypeFieldItem {
    id: number;
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[] | null;
    is_required: boolean;
    max_length: number | null;
    sort_order: number;
}

export interface DocumentTemplateItem {
    id: number;
    version: number;
    body_html: string;
    field_snapshot?: Array<{
        key: string;
        label: string;
        input_type: DocumentFieldInputType;
        options: string[] | null;
        is_required: boolean;
        max_length: number | null;
        sort_order: number;
    }>;
    created_by_label: string;
    created_at: string;
    is_current?: boolean;
}

export interface TemplatePlaceholderItem {
    group: PlaceholderGroup;
    key: string;
    token: string;
    label: string;
}

export interface PengurusJenisSuratEditProps {
    document_type: {
        public_id: string;
        code: string;
        name: string;
        description: string | null;
        attachment_policy: AttachmentPolicy;
        is_active: boolean;
        current_template_version: number | null;
        updated_at: string | null;
    };
    fields: DocumentTypeFieldItem[];
    current_template: DocumentTemplateItem | null;
    template_versions: DocumentTemplateItem[];
    preview_html: string;
    preview_letter_number: string;
    letterhead: LetterheadSettings;
    placeholders: TemplatePlaceholderItem[];
    input_types: DocumentFieldInputType[];
    attachment_policies: AttachmentPolicy[];
    upload_rules: UploadRules;
    can: {
        update: boolean;
        manage_fields: boolean;
        save_template: boolean;
    };
}

export type DocumentRequestStatus =
    | 'diajukan'
    | 'perlu_perbaikan'
    | 'diverifikasi'
    | 'disetujui'
    | 'ditolak'
    | 'dibatalkan'
    | 'dicetak'
    | 'siap_diambil'
    | 'diambil';

export type DocumentRequestKind = 'baru' | 'salinan';

export interface ActiveDocumentTypeOption {
    public_id: string;
    code: string;
    name: string;
    description: string | null;
    attachment_policy: AttachmentPolicy;
}

export interface ResidentDocumentRequestListItem {
    public_id: string;
    jenis: {
        public_id: string;
        code: string;
        name: string;
    };
    kind: DocumentRequestKind;
    status: DocumentRequestStatus;
    status_note: string | null;
    letter_number: string | null;
    applicant_name: string;
    purpose: string;
    forwarded_to_rw_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface DokumenIndexProps {
    requests: Paginated<ResidentDocumentRequestListItem>;
    document_types: ActiveDocumentTypeOption[];
    filters: {
        status: 'semua' | DocumentRequestStatus;
    };
    can: {
        create: boolean;
    };
}

export interface DocumentApplicantOption {
    public_id: string;
    full_name: string;
    family_relationship: string;
    nik: MaskedIdentifier;
}

export interface DocumentFormField {
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[] | null;
    is_required: boolean;
    max_length: number | null;
}

export interface DokumenCreateProps {
    document_type: ActiveDocumentTypeOption;
    fields: DocumentFormField[];
    applicants: DocumentApplicantOption[];
    upload_rules: UploadRules;
    can: {
        submit: boolean;
    };
}

export interface DocumentAttachmentItem {
    id: string;
    original_name: string;
    mime: string;
    size_kb: number;
    url: string;
}

export interface DokumenShowProps {
    pengajuan: {
        public_id: string;
        jenis: {
            code: string;
            name: string;
        };
        kind: DocumentRequestKind;
        status: DocumentRequestStatus;
        status_note: string | null;
        letter_number: string | null;
        pemohon: {
            nama: string;
            hubungan: string;
            nik: MaskedIdentifier;
        };
        purpose: string;
        fields: {
            key: string;
            label: string;
            value: string | null;
        }[];
        lampiran: DocumentAttachmentItem[];
        forwarded_to_rw_at: string | null;
        forwarded_note: string | null;
        pickup_instructions: string | null;
        created_at: string;
        timeline: TimelineItem[];
    };
    form_schema: {
        fields: DocumentFormField[];
        attachment_policy: AttachmentPolicy;
        upload_rules: UploadRules;
    } | null;
    can: {
        resubmit: boolean;
        cancel: boolean;
        preview: boolean;
        request_copy: boolean;
    };
}

export interface PengurusDocumentRequestListItem {
    public_id: string;
    jenis: {
        public_id: string;
        code: string;
        name: string;
    };
    kind: DocumentRequestKind;
    status: DocumentRequestStatus;
    status_note: string | null;
    letter_number: string | null;
    applicant_name: string;
    household_public_id: string;
    household_address: string;
    purpose: string;
    printed_count: number;
    forwarded_to_rw_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface PengurusDokumenIndexProps {
    requests: Paginated<PengurusDocumentRequestListItem>;
    filters: {
        q: string;
        status: 'perlu_tindakan' | 'semua' | DocumentRequestStatus;
    };
    status_counts: Record<string, number>;
}

export interface PengurusDocumentApplicantInfo {
    from_snapshot: boolean;
    nama: string;
    nik: MaskedIdentifier;
    no_kk: MaskedIdentifier;
    hubungan: string;
    tempat_lahir: string;
    tanggal_lahir: string;
    jenis_kelamin: string;
    agama: string;
    status_perkawinan: string;
    pekerjaan: string;
    kewarganegaraan: string;
    alamat: string;
    whatsapp_number: string | null;
}

export interface PengurusDokumenShowProps {
    pengajuan: {
        public_id: string;
        household_public_id: string;
        is_own_household: boolean;
        jenis: {
            public_id: string;
            code: string;
            name: string;
        };
        kind: DocumentRequestKind;
        status: DocumentRequestStatus;
        status_note: string | null;
        letter_number: string | null;
        approved_by_label: string | null;
        approved_at: string | null;
        printed_count: number;
        forwarded_to_rw_at: string | null;
        forwarded_note: string | null;
        pemohon: PengurusDocumentApplicantInfo;
        purpose: string;
        fields: {
            key: string;
            label: string;
            value: string | null;
        }[];
        lampiran: DocumentAttachmentItem[];
        created_at: string;
        timeline: TimelineItem[];
        whatsapp_terakhir: LatestWhatsAppSummary | null;
    };
    can: {
        verify: boolean;
        request_revision: boolean;
        reject: boolean;
        approve: boolean;
        print: boolean;
        preview: boolean;
        mark_ready: boolean;
        mark_picked_up: boolean;
        mark_forwarded_to_rw: boolean;
    };
}

export type WhatsAppMessageStatus = 'queued' | 'sent' | 'failed';

export interface LatestWhatsAppSummary {
    public_id: string;
    to_number: string | null;
    template_key: string;
    status: WhatsAppMessageStatus;
    attempts: number;
    last_error: string | null;
    sent_at: string | null;
    created_at: string;
    can: {
        resend: boolean;
    };
}

export interface WhatsAppMessageRow {
    public_id: string;
    household_public_id: string;
    household_label: string;
    to_number: string | null;
    template_key: string;
    body: string;
    status: WhatsAppMessageStatus;
    attempts: number;
    provider: string;
    provider_message_id: string | null;
    last_error: string | null;
    sent_at: string | null;
    created_at: string;
    resent_from_public_id: string | null;
    related_public_id: string | null;
    related_url: string | null;
    can: {
        resend: boolean;
    };
}

export interface PengurusWhatsAppIndexProps {
    messages: Paginated<WhatsAppMessageRow>;
    filters: {
        status: 'semua' | WhatsAppMessageStatus;
    };
    status_counts: {
        queued: number;
        sent: number;
        failed: number;
    };
}
