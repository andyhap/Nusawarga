import type { Paginated, UploadRules } from '../shared';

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
