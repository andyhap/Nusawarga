<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    FileCode2,
    History,
    Info,
    ListPlus,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import {
    DateLabel,
    EmptyState,
    FormField,
    RichTextEditor,
    SafeHtml,
} from '@/components/shared';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import {
    index as indexDocumentTypes,
    update as updateDocumentType,
} from '@/routes/pengurus/jenis-surat';
import { sync as syncFieldsRoute } from '@/routes/pengurus/jenis-surat/fields';
import { store as storeTemplateRoute } from '@/routes/pengurus/jenis-surat/templates';
import type {
    AttachmentPolicy,
    DocumentFieldInputType,
    DocumentTypeFieldItem,
    PengurusJenisSuratEditProps,
    PlaceholderGroup,
    TemplatePlaceholderItem,
} from '@/types/pages/Dokumen';
import type { RichTextPlaceholder } from '@/types/shared';

interface FieldDraft {
    localId: string;
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[];
    is_required: boolean;
    max_length: number | null;
}

interface FieldSubmitPayload {
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[] | null;
    is_required: boolean;
    max_length: number | null;
    sort_order: number;
}

const props = defineProps<PengurusJenisSuratEditProps>();

const activeTab = ref<'info' | 'fields' | 'template' | 'preview'>('info');

const POLICY_LABELS: Record<AttachmentPolicy, string> = {
    none: 'Tidak perlu lampiran',
    optional: 'Lampiran opsional',
    required: 'Wajib lampiran',
};

const INPUT_TYPE_LABELS: Record<DocumentFieldInputType, string> = {
    text: 'Teks Singkat (text)',
    textarea: 'Teks Panjang (textarea)',
    number: 'Angka (number)',
    date: 'Tanggal (date)',
    select: 'Pilihan (select)',
};

const PLACEHOLDER_GROUPS: Array<{
    key: PlaceholderGroup;
    title: string;
    description: string;
}> = [
    {
        key: 'pemohon',
        title: 'Data Pemohon',
        description: 'Biodata anggota keluarga yang diajukan pada surat.',
    },
    {
        key: 'kk',
        title: 'Kartu Keluarga (KK)',
        description: 'Alamat dan nomor KK keluarga pemohon.',
    },
    {
        key: 'pengajuan',
        title: 'Pengajuan & Field Tambahan',
        description: 'Keperluan surat serta nilai field tambahan khusus.',
    },
    {
        key: 'meta',
        title: 'Meta & Nomor Surat',
        description: 'Nomor surat otomatis, tanggal, dan nama Ketua RT.',
    },
];

let localIdSequence = 0;

function nextLocalId(): string {
    localIdSequence += 1;

    return `field-${localIdSequence}`;
}

function formatToken(key: string): string {
    return `{{${key}}}`;
}

function policyLabel(policy: AttachmentPolicy): string {
    return POLICY_LABELS[policy] ?? policy;
}

function inputTypeLabel(inputType: DocumentFieldInputType): string {
    return INPUT_TYPE_LABELS[inputType] ?? inputType;
}

function formatUploadLimit(maxKb: number): string {
    if (maxKb >= 1024 && maxKb % 1024 === 0) {
        return `${maxKb / 1024} MB`;
    }

    return `${maxKb} KB`;
}

function toFieldDraft(field: DocumentTypeFieldItem): FieldDraft {
    return {
        localId: nextLocalId(),
        key: field.key,
        label: field.label,
        input_type: field.input_type,
        options:
            field.input_type === 'select' ? [...(field.options ?? [])] : [],
        is_required: field.is_required,
        max_length: field.max_length,
    };
}

function normalizeFieldForCompare(
    field: Pick<
        FieldDraft,
        | 'key'
        | 'label'
        | 'input_type'
        | 'options'
        | 'is_required'
        | 'max_length'
    >,
): {
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[];
    is_required: boolean;
    max_length: number | null;
} {
    return {
        key: field.key.trim(),
        label: field.label.trim(),
        input_type: field.input_type,
        options:
            field.input_type === 'select'
                ? field.options
                      .map((opt) => opt.trim())
                      .filter((opt) => opt.length > 0)
                : [],
        is_required: Boolean(field.is_required),
        max_length:
            field.input_type === 'text' || field.input_type === 'textarea'
                ? field.max_length
                : null,
    };
}

const infoForm = useForm<{
    code: string;
    name: string;
    description: string;
    attachment_policy: AttachmentPolicy;
    is_active: boolean;
}>({
    code: props.document_type.code,
    name: props.document_type.name,
    description: props.document_type.description ?? '',
    attachment_policy: props.document_type.attachment_policy,
    is_active: props.document_type.is_active,
});

const fieldsDraft = ref<FieldDraft[]>(props.fields.map(toFieldDraft));

const fieldsForm = useForm<{ fields: FieldSubmitPayload[] }>({
    fields: [],
});

const templateForm = useForm<{ body_html: string }>({
    body_html: props.current_template?.body_html ?? '',
});

const fieldsDirty = computed(() => {
    const currentSnapshot = JSON.stringify(
        fieldsDraft.value.map(normalizeFieldForCompare),
    );
    const savedSnapshot = JSON.stringify(
        props.fields.map((field) =>
            normalizeFieldForCompare({
                key: field.key,
                label: field.label,
                input_type: field.input_type,
                options: field.options ?? [],
                is_required: field.is_required,
                max_length: field.max_length,
            }),
        ),
    );

    return currentSnapshot !== savedSnapshot;
});

const hasUnsavedChanges = computed(
    () => infoForm.isDirty || fieldsDirty.value || templateForm.isDirty,
);

const isSubmitting = ref(false);

function normalizeInfoCode(value: string | number): void {
    infoForm.code = String(value).toUpperCase();
}

function submitInfo(): void {
    if (!props.can.update || infoForm.processing) {
        return;
    }

    infoForm.code = infoForm.code.trim().toUpperCase();
    isSubmitting.value = true;

    infoForm.put(updateDocumentType(props.document_type.public_id).url, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            infoForm.defaults();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
        onCancel: () => {
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}

function fieldError(key: string): string | undefined {
    return (fieldsForm.errors as Record<string, string | undefined>)[key];
}

function addField(): void {
    if (!props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    fieldsDraft.value.push({
        localId: nextLocalId(),
        key: '',
        label: '',
        input_type: 'text',
        options: [],
        is_required: false,
        max_length: 150,
    });
}

function removeField(index: number): void {
    if (!props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    fieldsDraft.value.splice(index, 1);
    fieldsForm.clearErrors();
}

function moveField(index: number, direction: -1 | 1): void {
    if (!props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    const targetIndex = index + direction;

    if (targetIndex < 0 || targetIndex >= fieldsDraft.value.length) {
        return;
    }

    const updated = [...fieldsDraft.value];
    const [moved] = updated.splice(index, 1);

    if (!moved) {
        return;
    }

    updated.splice(targetIndex, 0, moved);
    fieldsDraft.value = updated;
    fieldsForm.clearErrors();
}

function handleInputTypeChange(
    index: number,
    nextType: DocumentFieldInputType,
): void {
    const field = fieldsDraft.value[index];

    if (!field) {
        return;
    }

    field.input_type = nextType;

    if (nextType === 'select' && field.options.length === 0) {
        field.options = [''];
    }

    if (
        (nextType === 'text' || nextType === 'textarea') &&
        field.max_length === null
    ) {
        field.max_length = 150;
    }
}

function updateFieldMaxLength(index: number, rawValue: string | number): void {
    const field = fieldsDraft.value[index];

    if (!field) {
        return;
    }

    const text = String(rawValue).trim();

    if (text === '') {
        field.max_length = null;

        return;
    }

    const parsed = Number(text);
    field.max_length = Number.isFinite(parsed) ? Math.trunc(parsed) : null;
}

function addFieldOption(fieldIndex: number): void {
    const field = fieldsDraft.value[fieldIndex];

    if (!field || !props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    field.options.push('');
}

function removeFieldOption(fieldIndex: number, optionIndex: number): void {
    const field = fieldsDraft.value[fieldIndex];

    if (!field || !props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    field.options.splice(optionIndex, 1);
}

function submitFields(): void {
    if (!props.can.manage_fields || fieldsForm.processing) {
        return;
    }

    isSubmitting.value = true;

    fieldsForm
        .transform(() => ({
            fields: fieldsDraft.value.map((field, idx) => ({
                key: field.key.trim(),
                label: field.label.trim(),
                input_type: field.input_type,
                options:
                    field.input_type === 'select'
                        ? field.options
                              .map((option) => option.trim())
                              .filter((option) => option.length > 0)
                        : null,
                is_required: field.is_required,
                max_length:
                    field.input_type === 'text' ||
                    field.input_type === 'textarea'
                        ? field.max_length
                        : null,
                sort_order: (idx + 1) * 10,
            })),
        }))
        .put(syncFieldsRoute(props.document_type.public_id).url, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                fieldsDraft.value = props.fields.map(toFieldDraft);
                fieldsForm.clearErrors();
            },
            onError: (errors) => {
                void nextTick(() => focusFirstError(errors));
            },
            onCancel: () => {
                isSubmitting.value = false;
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        });
}

const mergedPlaceholderCatalog = computed<TemplatePlaceholderItem[]>(() => {
    const baseItems = props.placeholders.filter(
        (item) => !item.key.startsWith('field.'),
    );
    const seenKeys = new Set(baseItems.map((item) => item.key));
    const dynamicItems: TemplatePlaceholderItem[] = [];

    for (const field of fieldsDraft.value) {
        const cleanKey = field.key.trim();

        if (cleanKey === '') {
            continue;
        }

        const fullKey = `field.${cleanKey}`;

        if (seenKeys.has(fullKey)) {
            continue;
        }

        seenKeys.add(fullKey);
        dynamicItems.push({
            group: 'pengajuan',
            key: fullKey,
            token: formatToken(fullKey),
            label: field.label.trim()
                ? `Field: ${field.label.trim()}`
                : `Field: ${cleanKey}`,
        });
    }

    return [...baseItems, ...dynamicItems];
});

const editorPlaceholders = computed<RichTextPlaceholder[]>(() =>
    mergedPlaceholderCatalog.value.map((item) => ({
        key: item.key,
        label: item.label,
    })),
);

function placeholdersForGroup(
    group: PlaceholderGroup,
): TemplatePlaceholderItem[] {
    return mergedPlaceholderCatalog.value.filter(
        (item) => item.group === group,
    );
}

function appendTokenToTemplate(key: string): void {
    if (!props.can.save_template || templateForm.processing) {
        return;
    }

    const token = formatToken(key);
    const current = templateForm.body_html;

    if (current.trim() === '') {
        templateForm.body_html = `<p>${token}</p>`;

        return;
    }

    if (current.trimEnd().endsWith('</p>')) {
        const lastClosingIndex = current.lastIndexOf('</p>');
        const before = current.slice(0, lastClosingIndex);
        const separator =
            before.endsWith(' ') || before.endsWith('>') ? '' : ' ';
        templateForm.body_html = `${before}${separator}${token}</p>`;

        return;
    }

    templateForm.body_html = `${current}<p>${token}</p>`;
}

function loadVersionIntoEditor(bodyHtml: string): void {
    if (!props.can.save_template || templateForm.processing) {
        return;
    }

    templateForm.clearErrors('body_html');
    templateForm.body_html = bodyHtml;
}

function submitTemplate(): void {
    if (!props.can.save_template || templateForm.processing) {
        return;
    }

    isSubmitting.value = true;

    templateForm.post(storeTemplateRoute(props.document_type.public_id).url, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            templateForm.body_html =
                props.current_template?.body_html ?? templateForm.body_html;
            templateForm.defaults();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
        onCancel: () => {
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
    if (
        isSubmitting.value ||
        infoForm.processing ||
        fieldsForm.processing ||
        templateForm.processing ||
        !hasUnsavedChanges.value
    ) {
        return;
    }

    event.preventDefault();
    event.returnValue = '';
}

let removeInertiaBeforeListener: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('beforeunload', handleBeforeUnload);

    removeInertiaBeforeListener = router.on('before', (event) => {
        if (event.detail.visit.prefetch) {
            return;
        }

        if (
            isSubmitting.value ||
            infoForm.processing ||
            fieldsForm.processing ||
            templateForm.processing ||
            !hasUnsavedChanges.value
        ) {
            return;
        }

        const confirmed = window.confirm(
            'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?',
        );

        if (!confirmed) {
            return false;
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', handleBeforeUnload);
    removeInertiaBeforeListener?.();
    removeInertiaBeforeListener = null;
});
</script>

<template>
    <Head :title="props.document_type.name" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div class="space-y-4">
            <Link
                :href="indexDocumentTypes().url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Daftar Jenis Surat</span>
            </Link>

            <header
                class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-800"
                        >
                            {{ props.document_type.code }}
                        </span>

                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                props.document_type.is_active
                                    ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                            "
                        >
                            {{
                                props.document_type.is_active
                                    ? 'Aktif'
                                    : 'Nonaktif'
                            }}
                        </span>

                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                props.document_type.current_template_version
                                    ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                    : 'border-amber-200 bg-amber-100 text-amber-800'
                            "
                        >
                            {{
                                props.document_type.current_template_version
                                    ? `Templat v${props.document_type.current_template_version}`
                                    : 'Belum ada templat'
                            }}
                        </span>

                        <span
                            v-if="hasUnsavedChanges"
                            class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                        >
                            <AlertTriangle
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            <span>Perubahan belum disimpan</span>
                        </span>
                    </div>

                    <h1
                        class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
                    >
                        {{ props.document_type.name }}
                    </h1>

                    <p
                        v-if="props.document_type.description"
                        class="text-sm text-slate-600"
                    >
                        {{ props.document_type.description }}
                    </p>
                </div>

                <div
                    class="shrink-0 space-y-1 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs text-slate-600"
                >
                    <p>
                        Contoh nomor:
                        <span class="font-mono font-semibold text-slate-900">
                            {{ props.preview_letter_number }}
                        </span>
                    </p>
                    <p>
                        Diperbarui:
                        <DateLabel
                            :value="props.document_type.updated_at"
                            class="font-medium text-slate-800"
                        />
                    </p>
                </div>
            </header>
        </div>

        <Tabs v-model="activeTab" default-value="info" class="space-y-4">
            <TabsList
                class="grid w-full grid-cols-2 gap-1 sm:inline-flex sm:w-fit"
            >
                <TabsTrigger
                    value="info"
                    class="min-h-11 px-2.5 text-xs sm:min-h-10 sm:px-3 sm:text-sm"
                >
                    Info &amp; Lampiran
                </TabsTrigger>
                <TabsTrigger
                    value="fields"
                    class="min-h-11 px-2.5 text-xs sm:min-h-10 sm:px-3 sm:text-sm"
                >
                    Field Tambahan ({{ fieldsDraft.length }})
                </TabsTrigger>
                <TabsTrigger
                    value="template"
                    class="min-h-11 px-2.5 text-xs sm:min-h-10 sm:px-3 sm:text-sm"
                >
                    Templat Surat
                </TabsTrigger>
                <TabsTrigger
                    value="preview"
                    class="min-h-11 px-2.5 text-xs sm:min-h-10 sm:px-3 sm:text-sm"
                >
                    Pratinjau
                </TabsTrigger>
            </TabsList>

            <TabsContent value="info" class="mt-0 space-y-6">
                <form
                    class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    @submit.prevent="submitInfo"
                >
                    <div class="space-y-1">
                        <h2 class="text-base font-semibold text-slate-900">
                            Informasi Jenis Surat &amp; Kebijakan Lampiran
                        </h2>
                        <p class="text-sm text-slate-600">
                            Atur identitas jenis surat, visibilitas di halaman
                            warga, dan ketentuan unggah lampiran.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="code"
                            label="Kode Jenis Surat"
                            :error="infoForm.errors.code"
                            hint="2-20 karakter: huruf kapital, angka, garis bawah, atau tanda hubung."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    :model-value="infoForm.code"
                                    name="code"
                                    type="text"
                                    maxlength="20"
                                    class="font-mono uppercase"
                                    required
                                    :disabled="
                                        !props.can.update || infoForm.processing
                                    "
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                    @update:model-value="normalizeInfoCode"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="name"
                            label="Nama Jenis Surat"
                            :error="infoForm.errors.name"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="infoForm.name"
                                    name="name"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :disabled="
                                        !props.can.update || infoForm.processing
                                    "
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <div class="sm:col-span-2">
                            <FormField
                                id="description"
                                label="Deskripsi Singkat"
                                :error="infoForm.errors.description"
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Textarea
                                        :id="id"
                                        v-model="infoForm.description"
                                        name="description"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Jelaskan kegunaan surat dan syarat ringkas bagi warga"
                                        :disabled="
                                            !props.can.update ||
                                            infoForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>

                        <FormField
                            id="attachment_policy"
                            label="Kebijakan Lampiran"
                            :error="infoForm.errors.attachment_policy"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    v-model="infoForm.attachment_policy"
                                    :disabled="
                                        !props.can.update || infoForm.processing
                                    "
                                >
                                    <SelectTrigger
                                        :id="id"
                                        class="min-h-11 w-full rounded-md bg-white"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih kebijakan lampiran"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="policy in props.attachment_policies"
                                            :key="policy"
                                            :value="policy"
                                        >
                                            {{ policyLabel(policy) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <FormField
                            id="is_active"
                            label="Status Jenis Surat"
                            :error="infoForm.errors.is_active"
                        >
                            <template #default="{ id }">
                                <div
                                    class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2"
                                >
                                    <span class="text-sm text-slate-700">
                                        {{
                                            infoForm.is_active
                                                ? 'Aktif (tampil untuk warga)'
                                                : 'Nonaktif (disembunyikan)'
                                        }}
                                    </span>
                                    <Switch
                                        :id="id"
                                        v-model="infoForm.is_active"
                                        :disabled="
                                            !props.can.update ||
                                            infoForm.processing
                                        "
                                    />
                                </div>
                            </template>
                        </FormField>
                    </div>

                    <div
                        class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-4"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-[#047857]"
                            aria-hidden="true"
                        />
                        <div
                            class="space-y-1 text-xs leading-relaxed text-slate-600"
                        >
                            <p class="font-semibold text-slate-800">
                                Ketentuan Unggah Lampiran Warga
                            </p>
                            <p v-if="infoForm.attachment_policy === 'none'">
                                Kebijakan saat ini tidak memerlukan lampiran,
                                sehingga kolom unggah berkas tidak ditampilkan
                                di formulir pengajuan warga.
                            </p>
                            <p v-else>
                                Warga dapat mengunggah maksimal
                                <span class="font-semibold text-slate-900">
                                    {{ props.upload_rules.max_files }} berkas
                                </span>
                                dengan ukuran maksimal
                                <span class="font-semibold text-slate-900">
                                    {{
                                        formatUploadLimit(
                                            props.upload_rules.max_kb,
                                        )
                                    }}
                                </span>
                                per berkas (format:
                                <span class="font-semibold text-slate-900">
                                    {{
                                        props.upload_rules.mimes
                                            .map((mime) => mime.toUpperCase())
                                            .join(', ')
                                    }}
                                </span>
                                ).
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="props.can.update"
                        class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p
                            v-if="infoForm.isDirty"
                            class="text-xs font-medium text-amber-800"
                        >
                            Ada perubahan informasi yang belum disimpan.
                        </p>
                        <span v-else />

                        <Button
                            type="submit"
                            class="min-h-11 w-full rounded-xl bg-[#047857] px-6 text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="infoForm.processing"
                        >
                            {{
                                infoForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Informasi'
                            }}
                        </Button>
                    </div>
                </form>
            </TabsContent>

            <TabsContent value="fields" class="mt-0 space-y-6">
                <form class="space-y-5" @submit.prevent="submitFields">
                    <section
                        class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="space-y-1">
                            <h2 class="text-base font-semibold text-slate-900">
                                Daftar Field Tambahan
                            </h2>
                            <p class="text-sm text-slate-600">
                                Field muncul pada form pengajuan warga sesuai
                                urutan di bawah dan dapat disisipkan ke templat
                                sebagai
                                <code
                                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-800"
                                >
                                    {{ formatToken('field.key_field') }}
                                </code>
                                .
                            </p>
                        </div>

                        <Button
                            v-if="props.can.manage_fields"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                            :disabled="fieldsForm.processing"
                            @click="addField"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            <span>Tambah Field</span>
                        </Button>
                    </section>

                    <div
                        v-if="fieldError('fields')"
                        id="fields"
                        role="alert"
                        tabindex="-1"
                        class="flex items-start gap-2.5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 outline-none focus-visible:ring-2 focus-visible:ring-red-600"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p>{{ fieldError('fields') }}</p>
                    </div>

                    <EmptyState
                        v-if="fieldsDraft.length === 0"
                        title="Belum ada field tambahan"
                        description="Tambahkan field khusus jika warga perlu mengisi data tambahan selain keperluan surat (misalnya nama usaha atau alamat tujuan)."
                    >
                        <template v-if="props.can.manage_fields" #action>
                            <Button
                                type="button"
                                class="min-h-11 gap-1.5 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                                :disabled="fieldsForm.processing"
                                @click="addField"
                            >
                                <Plus class="size-4" aria-hidden="true" />
                                <span>Tambah Field Pertama</span>
                            </Button>
                        </template>
                    </EmptyState>

                    <div v-else class="space-y-4">
                        <div
                            v-for="(field, idx) in fieldsDraft"
                            :key="field.localId"
                            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 tabular-nums"
                                    >
                                        #{{ idx + 1 }}
                                    </span>
                                    <span
                                        class="text-sm font-semibold text-slate-900"
                                    >
                                        {{
                                            field.label.trim() ||
                                            'Field Tanpa Label'
                                        }}
                                    </span>
                                    <code
                                        class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-mono text-xs text-[#047857]"
                                    >
                                        {{
                                            formatToken(
                                                `field.${field.key.trim() || 'key_field'}`,
                                            )
                                        }}
                                    </code>
                                </div>

                                <div
                                    v-if="props.can.manage_fields"
                                    class="flex flex-wrap items-center gap-2"
                                >
                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1 rounded-xl border-slate-200 px-3 text-xs"
                                        :disabled="
                                            idx === 0 || fieldsForm.processing
                                        "
                                        @click="moveField(idx, -1)"
                                    >
                                        <ArrowUp
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>Naik</span>
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1 rounded-xl border-slate-200 px-3 text-xs"
                                        :disabled="
                                            idx === fieldsDraft.length - 1 ||
                                            fieldsForm.processing
                                        "
                                        @click="moveField(idx, 1)"
                                    >
                                        <ArrowDown
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>Turun</span>
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1 rounded-xl border-red-200 bg-red-50/70 px-3 text-xs text-[#DC2626] hover:bg-red-100 hover:text-red-800"
                                        :disabled="fieldsForm.processing"
                                        @click="removeField(idx)"
                                    >
                                        <Trash2
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>Hapus</span>
                                    </Button>
                                </div>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12"
                            >
                                <div class="lg:col-span-4">
                                    <FormField
                                        :id="`fields.${idx}.key`"
                                        label="Key Field"
                                        :error="fieldError(`fields.${idx}.key`)"
                                        hint="Format ^[a-z][a-z0-9_]*$ (mis. nama_usaha)."
                                        required
                                    >
                                        <template
                                            #default="{
                                                id,
                                                describedBy,
                                                invalid,
                                            }"
                                        >
                                            <Input
                                                :id="id"
                                                v-model="field.key"
                                                type="text"
                                                maxlength="40"
                                                placeholder="nama_usaha"
                                                class="font-mono"
                                                required
                                                :disabled="
                                                    !props.can.manage_fields ||
                                                    fieldsForm.processing
                                                "
                                                :aria-describedby="describedBy"
                                                :aria-invalid="
                                                    invalid ? 'true' : undefined
                                                "
                                            />
                                        </template>
                                    </FormField>
                                </div>

                                <div class="lg:col-span-5">
                                    <FormField
                                        :id="`fields.${idx}.label`"
                                        label="Label Field"
                                        :error="
                                            fieldError(`fields.${idx}.label`)
                                        "
                                        required
                                    >
                                        <template
                                            #default="{
                                                id,
                                                describedBy,
                                                invalid,
                                            }"
                                        >
                                            <Input
                                                :id="id"
                                                v-model="field.label"
                                                type="text"
                                                maxlength="100"
                                                placeholder="Contoh: Nama Usaha"
                                                required
                                                :disabled="
                                                    !props.can.manage_fields ||
                                                    fieldsForm.processing
                                                "
                                                :aria-describedby="describedBy"
                                                :aria-invalid="
                                                    invalid ? 'true' : undefined
                                                "
                                            />
                                        </template>
                                    </FormField>
                                </div>

                                <div class="lg:col-span-3">
                                    <FormField
                                        :id="`fields.${idx}.input_type`"
                                        label="Tipe Input"
                                        :error="
                                            fieldError(
                                                `fields.${idx}.input_type`,
                                            )
                                        "
                                        required
                                    >
                                        <template
                                            #default="{
                                                id,
                                                describedBy,
                                                invalid,
                                            }"
                                        >
                                            <Select
                                                :model-value="field.input_type"
                                                :disabled="
                                                    !props.can.manage_fields ||
                                                    fieldsForm.processing
                                                "
                                                @update:model-value="
                                                    (val) =>
                                                        handleInputTypeChange(
                                                            idx,
                                                            String(
                                                                val,
                                                            ) as DocumentFieldInputType,
                                                        )
                                                "
                                            >
                                                <SelectTrigger
                                                    :id="id"
                                                    class="min-h-11 w-full rounded-md bg-white"
                                                    :aria-describedby="
                                                        describedBy
                                                    "
                                                    :aria-invalid="
                                                        invalid
                                                            ? 'true'
                                                            : undefined
                                                    "
                                                >
                                                    <SelectValue
                                                        placeholder="Pilih tipe"
                                                    />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem
                                                        v-for="type in props.input_types"
                                                        :key="type"
                                                        :value="type"
                                                    >
                                                        {{
                                                            inputTypeLabel(type)
                                                        }}
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </template>
                                    </FormField>
                                </div>

                                <div
                                    v-if="
                                        field.input_type === 'text' ||
                                        field.input_type === 'textarea'
                                    "
                                    class="lg:col-span-4"
                                >
                                    <FormField
                                        :id="`fields.${idx}.max_length`"
                                        label="Panjang Maksimal"
                                        :error="
                                            fieldError(
                                                `fields.${idx}.max_length`,
                                            )
                                        "
                                        hint="Opsional, 1 sampai 2000 karakter."
                                    >
                                        <template
                                            #default="{
                                                id,
                                                describedBy,
                                                invalid,
                                            }"
                                        >
                                            <Input
                                                :id="id"
                                                :model-value="
                                                    field.max_length ?? ''
                                                "
                                                type="number"
                                                min="1"
                                                max="2000"
                                                placeholder="150"
                                                :disabled="
                                                    !props.can.manage_fields ||
                                                    fieldsForm.processing
                                                "
                                                :aria-describedby="describedBy"
                                                :aria-invalid="
                                                    invalid ? 'true' : undefined
                                                "
                                                @update:model-value="
                                                    (val) =>
                                                        updateFieldMaxLength(
                                                            idx,
                                                            val,
                                                        )
                                                "
                                            />
                                        </template>
                                    </FormField>
                                </div>

                                <div class="lg:col-span-4">
                                    <FormField
                                        :id="`fields.${idx}.is_required`"
                                        label="Kewajiban Isi"
                                        :error="
                                            fieldError(
                                                `fields.${idx}.is_required`,
                                            )
                                        "
                                    >
                                        <template #default="{ id }">
                                            <div
                                                class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2"
                                            >
                                                <span
                                                    class="text-sm text-slate-700"
                                                >
                                                    {{
                                                        field.is_required
                                                            ? 'Wajib diisi pemohon'
                                                            : 'Opsional'
                                                    }}
                                                </span>
                                                <Switch
                                                    :id="id"
                                                    v-model="field.is_required"
                                                    :disabled="
                                                        !props.can
                                                            .manage_fields ||
                                                        fieldsForm.processing
                                                    "
                                                />
                                            </div>
                                        </template>
                                    </FormField>
                                </div>

                                <div
                                    v-if="field.input_type === 'select'"
                                    :id="`fields.${idx}.options`"
                                    class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:col-span-2 lg:col-span-12"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <div>
                                            <p
                                                class="text-sm font-semibold text-slate-900"
                                            >
                                                Daftar Opsi Pilihan
                                            </p>
                                            <p class="text-xs text-slate-600">
                                                Tambahkan minimal satu pilihan
                                                untuk dropdown warga.
                                            </p>
                                        </div>

                                        <Button
                                            v-if="props.can.manage_fields"
                                            type="button"
                                            variant="outline"
                                            class="min-h-11 gap-1.5 rounded-xl border-slate-200 bg-white px-3 text-xs"
                                            :disabled="fieldsForm.processing"
                                            @click="addFieldOption(idx)"
                                        >
                                            <ListPlus
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                            <span>Tambah Opsi</span>
                                        </Button>
                                    </div>

                                    <div
                                        v-if="field.options.length === 0"
                                        class="rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2.5 text-xs text-slate-600"
                                    >
                                        Belum ada opsi. Klik Tambah Opsi untuk
                                        menambahkan pilihan.
                                    </div>

                                    <div v-else class="space-y-2">
                                        <div
                                            v-for="(_, optIdx) in field.options"
                                            :key="`${field.localId}-opt-${optIdx}`"
                                            class="space-y-1"
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <Label
                                                    :for="`fields.${idx}.options.${optIdx}`"
                                                    class="sr-only"
                                                >
                                                    Opsi {{ optIdx + 1 }}
                                                </Label>
                                                <Input
                                                    :id="`fields.${idx}.options.${optIdx}`"
                                                    v-model="
                                                        field.options[optIdx]
                                                    "
                                                    type="text"
                                                    maxlength="100"
                                                    :placeholder="`Pilihan ${optIdx + 1}`"
                                                    class="min-h-11 flex-1 bg-white"
                                                    :disabled="
                                                        !props.can
                                                            .manage_fields ||
                                                        fieldsForm.processing
                                                    "
                                                />
                                                <Button
                                                    v-if="
                                                        props.can.manage_fields
                                                    "
                                                    type="button"
                                                    variant="outline"
                                                    class="min-h-11 min-w-11 shrink-0 rounded-xl border-red-200 bg-white text-[#DC2626] hover:bg-red-50 hover:text-red-800"
                                                    :aria-label="`Hapus opsi ${optIdx + 1}`"
                                                    :disabled="
                                                        fieldsForm.processing
                                                    "
                                                    @click="
                                                        removeFieldOption(
                                                            idx,
                                                            optIdx,
                                                        )
                                                    "
                                                >
                                                    <Trash2
                                                        class="size-4"
                                                        aria-hidden="true"
                                                    />
                                                </Button>
                                            </div>
                                            <InputError
                                                v-if="
                                                    fieldError(
                                                        `fields.${idx}.options.${optIdx}`,
                                                    )
                                                "
                                                :message="
                                                    fieldError(
                                                        `fields.${idx}.options.${optIdx}`,
                                                    )
                                                "
                                            />
                                        </div>
                                    </div>

                                    <InputError
                                        v-if="
                                            fieldError(`fields.${idx}.options`)
                                        "
                                        :message="
                                            fieldError(`fields.${idx}.options`)
                                        "
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="props.can.manage_fields"
                        class="flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                :disabled="fieldsForm.processing"
                                @click="addField"
                            >
                                <Plus class="size-4" aria-hidden="true" />
                                <span>Tambah Field</span>
                            </Button>

                            <p
                                v-if="fieldsDirty"
                                class="text-xs font-medium text-amber-800"
                            >
                                Ada perubahan daftar field yang belum disimpan.
                            </p>
                        </div>

                        <Button
                            type="submit"
                            class="min-h-11 w-full rounded-xl bg-[#047857] px-6 text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="fieldsForm.processing"
                        >
                            {{
                                fieldsForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Daftar Field'
                            }}
                        </Button>
                    </div>
                </form>
            </TabsContent>

            <TabsContent value="template" class="mt-0 space-y-6">
                <div
                    class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950"
                >
                    <FileCode2
                        class="mt-0.5 size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <div class="space-y-1">
                        <p class="font-semibold">
                            Versi Baru yang Tetap (Imutabel)
                        </p>
                        <p class="text-xs leading-relaxed text-emerald-900">
                            Menyimpan templat akan membuat versi baru (saat ini
                            <span class="font-semibold">
                                {{
                                    props.document_type.current_template_version
                                        ? `v${props.document_type.current_template_version}`
                                        : 'belum ada versi aktif'
                                }}
                            </span>
                            ) tanpa mengubah isi surat warga yang sudah
                            diterbitkan atau dicetak dengan versi sebelumnya.
                        </p>
                    </div>
                </div>

                <div
                    v-if="fieldsDirty"
                    role="status"
                    class="flex flex-col gap-2 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p>
                        Daftar field tambahan memiliki perubahan yang belum
                        disimpan. Simpan daftar field terlebih dahulu sebelum
                        memakai placeholder field baru di templat.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 shrink-0 rounded-xl border-amber-300 bg-white text-amber-900 hover:bg-amber-100 sm:min-h-9"
                        @click="activeTab = 'fields'"
                    >
                        Buka Field Tambahan
                    </Button>
                </div>

                <form
                    class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    @submit.prevent="submitTemplate"
                >
                    <FormField
                        id="body_html"
                        label="Editor Isi Templat Surat"
                        :error="templateForm.errors.body_html"
                        hint="Klik chip placeholder di toolbar editor untuk menyisipkan di posisi kursor."
                        required
                    >
                        <template #default="{ id }">
                            <RichTextEditor
                                :id="id"
                                v-model="templateForm.body_html"
                                :placeholders="editorPlaceholders"
                                :disabled="
                                    !props.can.save_template ||
                                    templateForm.processing
                                "
                                min-height-class="min-h-80"
                            />
                        </template>
                    </FormField>

                    <div
                        class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <div class="space-y-0.5">
                            <h3 class="text-sm font-semibold text-slate-900">
                                Panduan Kelompok Placeholder
                            </h3>
                            <p class="text-xs text-slate-600">
                                Klik chip berikut untuk menambahkan placeholder
                                ke draf templat, atau gunakan toolbar sisip di
                                atas editor.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div
                                v-for="group in PLACEHOLDER_GROUPS"
                                :key="group.key"
                                class="space-y-2 rounded-xl border border-slate-200 bg-white p-3.5"
                            >
                                <div>
                                    <p
                                        class="text-xs font-semibold text-slate-900"
                                    >
                                        {{ group.title }}
                                    </p>
                                    <p class="text-[11px] text-slate-500">
                                        {{ group.description }}
                                    </p>
                                </div>

                                <div
                                    v-if="
                                        placeholdersForGroup(group.key)
                                            .length === 0
                                    "
                                    class="text-xs text-slate-500"
                                >
                                    Belum ada placeholder pada kelompok ini.
                                </div>

                                <div v-else class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="item in placeholdersForGroup(
                                            group.key,
                                        )"
                                        :key="item.key"
                                        type="button"
                                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-left text-xs transition-colors outline-none hover:border-emerald-300 hover:bg-emerald-50 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-8"
                                        :disabled="
                                            !props.can.save_template ||
                                            templateForm.processing
                                        "
                                        :title="item.label"
                                        @click="appendTokenToTemplate(item.key)"
                                    >
                                        <span
                                            class="font-medium text-slate-700"
                                        >
                                            {{ item.label }}
                                        </span>
                                        <code
                                            class="font-mono text-[11px] text-[#047857]"
                                        >
                                            {{ formatToken(item.key) }}
                                        </code>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="props.can.save_template"
                        class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p
                            v-if="templateForm.isDirty"
                            class="text-xs font-medium text-amber-800"
                        >
                            Isi templat berubah dan belum disimpan sebagai versi
                            baru.
                        </p>
                        <span v-else />

                        <Button
                            type="submit"
                            class="min-h-11 w-full rounded-xl bg-[#047857] px-6 text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="templateForm.processing"
                        >
                            {{
                                templateForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Sebagai Versi Baru'
                            }}
                        </Button>
                    </div>
                </form>

                <section
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="flex items-center gap-2">
                        <History
                            class="size-4 text-[#047857]"
                            aria-hidden="true"
                        />
                        <h2 class="text-base font-semibold text-slate-900">
                            Riwayat Versi Templat
                        </h2>
                    </div>

                    <EmptyState
                        v-if="props.template_versions.length === 0"
                        title="Belum ada riwayat versi"
                        description="Simpan templat pertama di editor di atas untuk membuat versi v1."
                    />

                    <ul v-else class="divide-y divide-slate-100">
                        <li
                            v-for="version in props.template_versions"
                            :key="version.id"
                            class="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="font-mono text-sm font-semibold text-slate-900"
                                    >
                                        v{{ version.version }}
                                    </span>
                                    <span
                                        v-if="version.is_current"
                                        class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                                    >
                                        Aktif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600">
                                    Disimpan oleh
                                    <span class="font-medium text-slate-800">
                                        {{ version.created_by_label }}
                                    </span>
                                    pada
                                    <DateLabel
                                        :value="version.created_at"
                                        show-time
                                    />
                                </p>
                            </div>

                            <Button
                                v-if="props.can.save_template"
                                type="button"
                                variant="outline"
                                class="min-h-11 w-full shrink-0 rounded-xl border-slate-200 sm:w-auto"
                                :disabled="templateForm.processing"
                                @click="
                                    loadVersionIntoEditor(version.body_html)
                                "
                            >
                                Muat ke Editor
                            </Button>
                        </li>
                    </ul>
                </section>
            </TabsContent>

            <TabsContent value="preview" class="mt-0 space-y-6">
                <div
                    v-if="templateForm.isDirty || fieldsDirty"
                    role="status"
                    class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-2.5">
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p class="text-xs leading-relaxed sm:text-sm">
                            Pratinjau di bawah menampilkan templat dan field
                            versi aktif terakhir dari server sebelum perubahan
                            baru Anda disimpan.
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 shrink-0 rounded-xl border-amber-300 bg-white text-amber-900 hover:bg-amber-100 sm:min-h-9"
                        @click="
                            activeTab = templateForm.isDirty
                                ? 'template'
                                : 'fields'
                        "
                    >
                        Kembali ke Editor
                    </Button>
                </div>

                <div
                    class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10"
                >
                    <div
                        class="border-b-2 border-slate-800 pb-4 text-center text-slate-900"
                    >
                        <p class="text-sm font-bold uppercase sm:text-base">
                            {{ props.letterhead.rt_name }}
                            {{ props.letterhead.rw_name }} -
                            {{ props.letterhead.kelurahan_name }}
                        </p>
                        <p class="mt-0.5 text-xs font-medium sm:text-sm">
                            {{ props.letterhead.kecamatan_name }},
                            {{ props.letterhead.kabupaten_name }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">
                            {{ props.letterhead.letterhead_address }}
                        </p>
                    </div>

                    <div class="mt-6 text-center">
                        <h2
                            class="text-base font-bold text-slate-900 uppercase underline underline-offset-4 sm:text-lg"
                        >
                            {{ props.document_type.name }}
                        </h2>
                        <p
                            class="mt-1 font-mono text-xs text-slate-700 sm:text-sm"
                        >
                            Nomor: {{ props.preview_letter_number }}
                        </p>
                    </div>

                    <div v-if="props.preview_html.trim() !== ''" class="mt-6">
                        <SafeHtml :html="props.preview_html" />
                    </div>

                    <div v-else class="mt-6">
                        <EmptyState
                            title="Belum ada isi templat"
                            description="Simpan isi templat surat pada tab Templat Surat untuk melihat pratinjau hasil render."
                        />
                    </div>
                </div>
            </TabsContent>
        </Tabs>
    </div>
</template>
