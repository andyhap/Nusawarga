<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    Ban,
    CheckCircle2,
    Copy,
    Download,
    Eye,
    FileText,
    Info,
    Send,
    XCircle,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DateLabel,
    FileUpload,
    FormField,
    MaskedId,
    StatusBadge,
    Timeline,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { familyRelationshipLabel } from '@/lib/warga-labels';
import {
    cancel as cancelDocument,
    index as indexDocuments,
    preview as previewDocument,
    copy as requestCopyDocument,
    update as updateDocument,
} from '@/routes/dokumen';
import type {
    DocumentFieldInputType,
    DocumentFormField,
    DokumenShowProps,
} from '@/types/pages/Dokumen';
import type { ExistingUploadFile } from '@/types/shared';

const props = defineProps<DokumenShowProps>();

function buildInitialFieldValues(): Record<string, string> {
    const existingByKey = new Map<string, string>();

    for (const item of props.pengajuan.fields) {
        existingByKey.set(item.key, item.value ?? '');
    }

    const values: Record<string, string> = {};

    if (props.form_schema) {
        for (const field of props.form_schema.fields) {
            values[field.key] = existingByKey.get(field.key) ?? '';
        }
    } else {
        for (const item of props.pengajuan.fields) {
            values[item.key] = item.value ?? '';
        }
    }

    return values;
}

const resubmitForm = useForm<{
    _method: 'put';
    purpose: string;
    field_values: Record<string, string>;
    attachments: File[];
    remove_attachment_ids: string[];
}>({
    _method: 'put',
    purpose: props.pengajuan.purpose,
    field_values: buildInitialFieldValues(),
    attachments: [],
    remove_attachment_ids: [],
});

const cancelDialogOpen = ref(false);
const canceling = ref(false);
const cancelError = ref<string | null>(null);

watch(
    () => [props.pengajuan.public_id, props.pengajuan.status],
    () => {
        resubmitForm.purpose = props.pengajuan.purpose;
        resubmitForm.field_values = buildInitialFieldValues();
        resubmitForm.attachments = [];
        resubmitForm.remove_attachment_ids = [];
        resubmitForm.clearErrors();
        cancelError.value = null;
    },
);

const resubmitErrors = computed(
    () => resubmitForm.errors as Record<string, string | undefined>,
);

const existingUploadFiles = computed<ExistingUploadFile[]>(() =>
    props.pengajuan.lampiran.map((item) => ({
        id: item.id,
        name: item.original_name,
        sizeLabel: `${item.size_kb} KB`,
        url: item.url,
    })),
);

const isResubmitAttachmentRequired = computed(
    () => props.form_schema?.attachment_policy === 'required',
);

const resubmitAttachmentError = computed(() => {
    if (resubmitErrors.value.attachments) {
        return resubmitErrors.value.attachments;
    }

    const nestedEntry = Object.entries(resubmitErrors.value).find(
        ([key, value]) =>
            key.startsWith('attachments.') &&
            typeof value === 'string' &&
            value.trim() !== '',
    );

    return nestedEntry?.[1];
});

function formatFieldDisplay(value: string | null): string {
    return value !== null && value !== '' ? value : '-';
}

function resubmitFieldError(key: string): string | undefined {
    return resubmitErrors.value[`field_values.${key}`];
}

function fieldHint(field: DocumentFormField): string | undefined {
    if (field.max_length && field.input_type !== 'select') {
        return `Maksimal ${field.max_length} karakter.`;
    }

    return undefined;
}

function resolveInputType(
    inputType: DocumentFieldInputType,
): 'text' | 'number' | 'date' {
    if (inputType === 'date') {
        return 'date';
    }

    if (inputType === 'number') {
        return 'number';
    }

    return 'text';
}

function nonEmptyOptions(options: string[] | null): string[] {
    return (options ?? []).filter((option) => option !== '');
}

function normalizeErrorKeys(
    errors: Record<string, string | undefined>,
): Record<string, string | undefined> {
    const normalized: Record<string, string | undefined> = { ...errors };

    if (!normalized.attachments) {
        const nestedAttachment = Object.entries(errors).find(
            ([key, value]) =>
                key.startsWith('attachments.') &&
                typeof value === 'string' &&
                value.trim() !== '',
        );

        if (nestedAttachment?.[1]) {
            normalized.attachments = nestedAttachment[1];
        }
    }

    return normalized;
}

function submitRevision(): void {
    if (!props.can.resubmit || !props.form_schema || resubmitForm.processing) {
        return;
    }

    resubmitForm.post(updateDocument(props.pengajuan.public_id).url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            resubmitForm.attachments = [];
            resubmitForm.remove_attachment_ids = [];
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(normalizeErrorKeys(errors)));
        },
    });
}

const copyDialogOpen = ref(false);
const copyForm = useForm({
    purpose: '',
});
const copyErrors = computed(
    () => copyForm.errors as Record<string, string | undefined>,
);

function openCopyDialog(): void {
    copyForm.clearErrors();
    copyForm.reset();
    copyDialogOpen.value = true;
}

function handleCopyDialogOpenChange(nextOpen: boolean): void {
    if (copyForm.processing && !nextOpen) {
        return;
    }

    copyDialogOpen.value = nextOpen;

    if (!nextOpen) {
        copyForm.clearErrors();
    }
}

function submitCopyRequest(): void {
    if (!props.can.request_copy || copyForm.processing) {
        return;
    }

    copyForm.post(requestCopyDocument(props.pengajuan.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            copyDialogOpen.value = false;
            copyForm.reset();
        },
        onError: () => {
            void nextTick(() => {
                document.getElementById('copy-purpose')?.focus();
            });
        },
    });
}

function submitCancel(): void {
    if (!props.can.cancel || canceling.value) {
        return;
    }

    cancelError.value = null;

    router.post(
        cancelDocument(props.pengajuan.public_id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                canceling.value = true;
            },
            onSuccess: () => {
                cancelDialogOpen.value = false;
            },
            onError: (errors) => {
                cancelDialogOpen.value = false;
                cancelError.value =
                    (errors as Record<string, string | undefined>).status ??
                    'Pengajuan surat tidak dapat dibatalkan saat ini.';
            },
            onFinish: () => {
                canceling.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="`Detail ${props.pengajuan.jenis.name}`" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <div class="space-y-4">
            <div>
                <Link
                    :href="indexDocuments().url"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    <span>Kembali ke Surat Saya</span>
                </Link>
            </div>

            <header class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-800"
                    >
                        {{ props.pengajuan.jenis.code }}
                    </span>
                    <span
                        v-if="props.pengajuan.kind === 'salinan'"
                        class="inline-flex items-center rounded-full border border-purple-200 bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800"
                    >
                        Salinan
                    </span>
                    <StatusBadge
                        module="surat"
                        :status="props.pengajuan.status"
                    />
                </div>

                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    {{ props.pengajuan.jenis.name }}
                </h1>
            </header>
        </div>

        <div class="space-y-3">
            <div
                v-if="props.pengajuan.status === 'siap_diambil'"
                role="status"
                class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-[#ECFDF5] p-4 text-sm text-emerald-950 sm:p-5"
            >
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-[#047857]"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-1">
                    <p class="text-base font-semibold text-[#065F46]">
                        Surat Siap Diambil
                    </p>
                    <p
                        v-if="props.pengajuan.pickup_instructions"
                        class="leading-relaxed whitespace-pre-line text-emerald-900"
                    >
                        {{ props.pengajuan.pickup_instructions }}
                    </p>
                    <p v-else class="leading-relaxed text-emerald-900">
                        Silakan mengambil surat fisik Anda melalui pengurus RT.
                    </p>
                </div>
            </div>

            <div
                v-if="props.pengajuan.status === 'perlu_perbaikan'"
                role="alert"
                class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950 sm:p-5"
            >
                <AlertTriangle
                    class="mt-0.5 size-5 shrink-0 text-amber-700"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-1">
                    <p class="text-base font-semibold">
                        Pengajuan Perlu Perbaikan
                    </p>
                    <p
                        v-if="props.pengajuan.status_note"
                        class="leading-relaxed whitespace-pre-line text-amber-900"
                    >
                        {{ props.pengajuan.status_note }}
                    </p>
                </div>
            </div>

            <div
                v-if="props.pengajuan.status === 'ditolak'"
                role="alert"
                class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-950 sm:p-5"
            >
                <XCircle
                    class="mt-0.5 size-5 shrink-0 text-[#DC2626]"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-1">
                    <p class="text-base font-semibold">Pengajuan Ditolak</p>
                    <p
                        v-if="props.pengajuan.status_note"
                        class="leading-relaxed whitespace-pre-line text-red-900"
                    >
                        {{ props.pengajuan.status_note }}
                    </p>
                </div>
            </div>

            <div
                v-if="props.pengajuan.forwarded_to_rw_at !== null"
                role="status"
                class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950 sm:p-5"
            >
                <Send
                    class="mt-0.5 size-5 shrink-0 text-blue-700"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <p class="font-semibold">Diteruskan ke RW/Desa</p>
                        <DateLabel
                            :value="props.pengajuan.forwarded_to_rw_at"
                            show-time
                            class="text-xs font-medium text-blue-800"
                        />
                    </div>
                    <p
                        v-if="props.pengajuan.forwarded_note"
                        class="leading-relaxed whitespace-pre-line text-blue-900"
                    >
                        {{ props.pengajuan.forwarded_note }}
                    </p>
                </div>
            </div>
        </div>

        <section
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4"
            >
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-slate-900">
                        Ringkasan Pengajuan &amp; Pemohon
                    </h2>
                    <p class="text-xs text-slate-600">
                        Diajukan pada
                        <DateLabel
                            :value="props.pengajuan.created_at"
                            show-time
                        />
                    </p>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-medium text-slate-500">
                        Nomor Surat
                    </p>
                    <p
                        class="text-sm font-semibold text-slate-900"
                        :class="
                            props.pengajuan.letter_number
                                ? 'font-mono tabular-nums'
                                : ''
                        "
                    >
                        {{
                            props.pengajuan.letter_number ?? 'Belum diterbitkan'
                        }}
                    </p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="space-y-1">
                    <dt class="text-xs font-medium text-slate-500">
                        Nama Pemohon
                    </dt>
                    <dd class="font-semibold text-slate-900">
                        {{ props.pengajuan.pemohon.nama }}
                    </dd>
                </div>

                <div class="space-y-1">
                    <dt class="text-xs font-medium text-slate-500">
                        Hubungan dalam KK
                    </dt>
                    <dd class="font-medium text-slate-900">
                        {{
                            familyRelationshipLabel(
                                props.pengajuan.pemohon.hubungan,
                            )
                        }}
                    </dd>
                </div>

                <div class="space-y-1 sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">
                        NIK Pemohon
                    </dt>
                    <dd>
                        <MaskedId
                            :value="props.pengajuan.pemohon.nik"
                            label="NIK Pemohon"
                        />
                    </dd>
                </div>

                <div class="space-y-1 sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">
                        Keperluan Surat
                    </dt>
                    <dd
                        class="leading-relaxed font-medium break-words whitespace-pre-line text-slate-900"
                    >
                        {{ props.pengajuan.purpose }}
                    </dd>
                </div>

                <div
                    v-for="field in props.pengajuan.fields"
                    :key="field.key"
                    class="space-y-1"
                >
                    <dt class="text-xs font-medium text-slate-500">
                        {{ field.label }}
                    </dt>
                    <dd
                        class="leading-relaxed font-medium break-words whitespace-pre-line text-slate-900"
                    >
                        {{ formatFieldDisplay(field.value) }}
                    </dd>
                </div>
            </dl>

            <div class="space-y-2.5 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">
                    Lampiran Pengajuan
                </h3>

                <p
                    v-if="props.pengajuan.lampiran.length === 0"
                    class="text-sm text-slate-500"
                >
                    Tidak ada lampiran pada pengajuan ini.
                </p>

                <ul v-else class="space-y-2">
                    <li v-for="att in props.pengajuan.lampiran" :key="att.id">
                        <a
                            :href="att.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm transition-colors hover:border-[#047857] hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <span class="flex min-w-0 items-center gap-2.5">
                                <FileText
                                    class="size-4 shrink-0 text-[#047857]"
                                    aria-hidden="true"
                                />
                                <span
                                    class="truncate font-medium text-slate-900"
                                >
                                    {{ att.original_name }}
                                </span>
                            </span>

                            <span
                                class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium text-[#047857]"
                            >
                                <span class="text-slate-500 tabular-nums">
                                    {{ att.size_kb }} KB
                                </span>
                                <Download class="size-4" aria-hidden="true" />
                            </span>
                        </a>
                    </li>
                </ul>
            </div>

            <div
                v-if="cancelError"
                role="alert"
                class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-900"
            >
                <AlertCircle
                    class="mt-0.5 size-4 shrink-0 text-red-700"
                    aria-hidden="true"
                />
                <p>{{ cancelError }}</p>
            </div>

            <div
                v-if="
                    props.can.preview ||
                    props.can.request_copy ||
                    props.can.cancel
                "
                class="flex flex-col gap-2.5 border-t border-slate-100 pt-4 sm:flex-row sm:flex-wrap sm:items-center"
            >
                <a
                    v-if="props.can.preview"
                    :href="previewDocument(props.pengajuan.public_id).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-[#047857] bg-white px-4 text-sm font-medium text-[#047857] transition-colors hover:bg-emerald-50 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-auto"
                >
                    <Eye class="size-4" aria-hidden="true" />
                    <span>Pratinjau PDF (Watermark)</span>
                </a>

                <Button
                    v-if="props.can.request_copy"
                    type="button"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openCopyDialog"
                >
                    <Copy class="size-4" aria-hidden="true" />
                    <span>Ajukan Salinan</span>
                </Button>

                <Button
                    v-if="props.can.cancel"
                    type="button"
                    variant="destructive"
                    class="min-h-11 w-full gap-2 rounded-xl px-4 sm:w-auto"
                    :disabled="canceling"
                    @click="cancelDialogOpen = true"
                >
                    <Ban class="size-4" aria-hidden="true" />
                    <span>Batalkan Pengajuan</span>
                </Button>
            </div>
        </section>

        <section
            v-if="props.can.resubmit && props.form_schema"
            class="space-y-5 rounded-2xl border border-amber-200 bg-white p-5 sm:p-6"
        >
            <div class="space-y-1">
                <h2 class="text-base font-semibold text-slate-900">
                    Perbaiki &amp; Kirim Ulang Pengajuan
                </h2>
                <p class="text-sm text-slate-600">
                    Sesuaikan data atau lampiran sesuai catatan pengurus, lalu
                    kirim ulang pengajuan Anda.
                </p>
            </div>

            <div
                v-if="resubmitErrors.status"
                role="alert"
                class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-900"
            >
                <AlertCircle
                    class="mt-0.5 size-4 shrink-0 text-red-700"
                    aria-hidden="true"
                />
                <p>{{ resubmitErrors.status }}</p>
            </div>

            <form class="space-y-5" @submit.prevent="submitRevision">
                <FormField
                    id="purpose"
                    label="Keperluan Surat"
                    :error="resubmitErrors.purpose"
                    hint="Maksimal 255 karakter."
                    required
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Textarea
                            :id="id"
                            v-model="resubmitForm.purpose"
                            rows="3"
                            maxlength="255"
                            class="rounded-xl"
                            :disabled="resubmitForm.processing"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                            required
                        />
                    </template>
                </FormField>

                <FormField
                    v-for="field in props.form_schema.fields"
                    :id="`field_values.${field.key}`"
                    :key="field.key"
                    :label="field.label"
                    :required="field.is_required"
                    :error="resubmitFieldError(field.key)"
                    :hint="fieldHint(field)"
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Textarea
                            v-if="field.input_type === 'textarea'"
                            :id="id"
                            v-model="resubmitForm.field_values[field.key]"
                            rows="3"
                            :required="field.is_required"
                            :maxlength="field.max_length ?? undefined"
                            class="rounded-xl"
                            :disabled="resubmitForm.processing"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        />

                        <Select
                            v-else-if="field.input_type === 'select'"
                            v-model="resubmitForm.field_values[field.key]"
                            :disabled="resubmitForm.processing"
                        >
                            <SelectTrigger
                                :id="id"
                                class="min-h-11 w-full rounded-xl bg-white"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            >
                                <SelectValue
                                    :placeholder="`Pilih ${field.label}`"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in nonEmptyOptions(
                                        field.options,
                                    )"
                                    :key="option"
                                    :value="option"
                                >
                                    {{ option }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Input
                            v-else
                            :id="id"
                            v-model="resubmitForm.field_values[field.key]"
                            :type="resolveInputType(field.input_type)"
                            :inputmode="
                                field.input_type === 'number'
                                    ? 'decimal'
                                    : undefined
                            "
                            :required="field.is_required"
                            :maxlength="field.max_length ?? undefined"
                            class="min-h-11 rounded-xl"
                            :disabled="resubmitForm.processing"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        />
                    </template>
                </FormField>

                <div
                    v-if="props.form_schema.attachment_policy !== 'none'"
                    class="grid gap-1.5"
                    data-field="attachments"
                >
                    <Label
                        for="resubmit-attachments-input"
                        class="flex items-center gap-1 text-sm font-medium text-slate-900"
                    >
                        <span>Lampiran Dokumen</span>
                        <span
                            v-if="isResubmitAttachmentRequired"
                            class="text-red-600"
                            aria-hidden="true"
                        >
                            *
                        </span>
                        <span
                            v-if="isResubmitAttachmentRequired"
                            class="sr-only"
                        >
                            wajib
                        </span>
                    </Label>

                    <p class="text-xs leading-relaxed text-slate-600">
                        Anda dapat menghapus lampiran lama yang kurang tepat
                        atau menambahkan berkas baru.
                    </p>

                    <FileUpload
                        id="resubmit-attachments-input"
                        v-model="resubmitForm.attachments"
                        v-model:removed-existing-ids="
                            resubmitForm.remove_attachment_ids
                        "
                        :rules="props.form_schema.upload_rules"
                        :existing-files="existingUploadFiles"
                        :progress="resubmitForm.progress?.percentage ?? null"
                        :disabled="resubmitForm.processing"
                        :error="resubmitAttachmentError"
                        :accept-capture="true"
                    />
                </div>

                <div class="flex justify-end pt-1">
                    <Button
                        type="submit"
                        class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                        :disabled="resubmitForm.processing"
                    >
                        <Spinner v-if="resubmitForm.processing" />
                        <span>
                            {{
                                resubmitForm.processing
                                    ? 'Mengirim Ulang...'
                                    : 'Kirim Ulang Pengajuan'
                            }}
                        </span>
                    </Button>
                </div>
            </form>
        </section>

        <section
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div class="space-y-1">
                <h2 class="text-base font-semibold text-slate-900">
                    Riwayat Status
                </h2>
                <p class="text-sm text-slate-600">
                    Catatan proses verifikasi, persetujuan, hingga pengambilan
                    surat.
                </p>
            </div>

            <Timeline :items="props.pengajuan.timeline" status-module="surat" />
        </section>

        <Dialog
            :open="copyDialogOpen"
            @update:open="handleCopyDialogOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitCopyRequest">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            Ajukan Salinan Surat
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Salinan memakai nomor dan templat surat asal yang
                            sama dan akan diproses oleh pengurus RT.
                        </DialogDescription>
                    </DialogHeader>

                    <div
                        v-if="copyErrors.status"
                        role="alert"
                        class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-900"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-red-700"
                            aria-hidden="true"
                        />
                        <p>{{ copyErrors.status }}</p>
                    </div>

                    <FormField
                        id="copy-purpose"
                        label="Keperluan Salinan"
                        :error="copyErrors.purpose"
                        hint="Maksimal 255 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="copyForm.purpose"
                                rows="3"
                                maxlength="255"
                                placeholder="Contoh: Salinan tambahan untuk berkas arsip"
                                class="rounded-xl"
                                :disabled="copyForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                required
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="copyForm.processing"
                            @click="handleCopyDialogOpenChange(false)"
                        >
                            Batal
                        </Button>

                        <Button
                            type="submit"
                            class="min-h-11 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="copyForm.processing"
                        >
                            <Spinner v-if="copyForm.processing" />
                            <span>
                                {{
                                    copyForm.processing
                                        ? 'Mengirim...'
                                        : 'Kirim Permintaan Salinan'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            v-model:open="cancelDialogOpen"
            title="Batalkan Pengajuan Surat"
            description="Pengajuan surat yang dibatalkan tidak dapat dipulihkan kembali. Anda perlu mengajukan ulang jika masih membutuhkan surat ini."
            confirm-label="Ya, Batalkan Pengajuan"
            cancel-label="Kembali"
            variant="destructive"
            :processing="canceling"
            @confirm="submitCancel"
        />
    </div>
</template>
