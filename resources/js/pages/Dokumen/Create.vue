<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, Info } from '@lucide/vue';
import { computed, nextTick } from 'vue';
import { FileUpload, FormField } from '@/components/shared';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { familyRelationshipLabel } from '@/lib/warga-labels';
import {
    index as indexDocuments,
    store as storeDocument,
} from '@/routes/dokumen';
import type {
    AttachmentPolicy,
    DocumentFieldInputType,
    DocumentFormField,
    DokumenCreateProps,
} from '@/types/pages/Dokumen';

const props = defineProps<DokumenCreateProps>();

const ATTACHMENT_POLICY_META: Record<
    AttachmentPolicy,
    { label: string; className: string }
> = {
    none: {
        label: 'Tidak perlu lampiran',
        className: 'border-slate-200 bg-slate-100 text-slate-700',
    },
    optional: {
        label: 'Lampiran opsional',
        className: 'border-blue-200 bg-blue-50 text-blue-700',
    },
    required: {
        label: 'Wajib lampiran',
        className: 'border-amber-200 bg-amber-100 text-amber-800',
    },
};

const initialFieldValues: Record<string, string> = {};

for (const field of props.fields) {
    initialFieldValues[field.key] = '';
}

const form = useForm<{
    document_type_public_id: string;
    applicant_resident_public_id: string;
    purpose: string;
    field_values: Record<string, string>;
    attachments: File[];
}>({
    document_type_public_id: props.document_type.public_id,
    applicant_resident_public_id: props.applicants[0]?.public_id ?? '',
    purpose: '',
    field_values: initialFieldValues,
    attachments: [],
});

const canSubmitForm = computed(
    () => props.can.submit && props.applicants.length > 0,
);

const policyMeta = computed(
    () =>
        ATTACHMENT_POLICY_META[props.document_type.attachment_policy] ??
        ATTACHMENT_POLICY_META.optional,
);

const isAttachmentRequired = computed(
    () => props.document_type.attachment_policy === 'required',
);

const formErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const attachmentError = computed(() => {
    if (formErrors.value.attachments) {
        return formErrors.value.attachments;
    }

    const nestedEntry = Object.entries(formErrors.value).find(
        ([key, value]) =>
            key.startsWith('attachments.') &&
            typeof value === 'string' &&
            value.trim() !== '',
    );

    return nestedEntry?.[1];
});

function fieldError(key: string): string | undefined {
    return formErrors.value[`field_values.${key}`];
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

function submit(): void {
    if (!canSubmitForm.value || form.processing) {
        return;
    }

    form.post(storeDocument().url, {
        forceFormData: true,
        preserveScroll: true,
        onError: (errors) => {
            void nextTick(() => focusFirstError(normalizeErrorKeys(errors)));
        },
    });
}
</script>

<template>
    <Head :title="`Ajukan ${props.document_type.name}`" />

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
                        {{ props.document_type.code }}
                    </span>
                    <span
                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                        :class="policyMeta.className"
                    >
                        {{ policyMeta.label }}
                    </span>
                </div>

                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Ajukan {{ props.document_type.name }}
                </h1>

                <p
                    v-if="props.document_type.description"
                    class="text-sm leading-relaxed text-slate-600"
                >
                    {{ props.document_type.description }}
                </p>
            </header>
        </div>

        <div
            v-if="!canSubmitForm"
            role="status"
            class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"
        >
            <Info
                class="mt-0.5 size-5 shrink-0 text-amber-700"
                aria-hidden="true"
            />
            <div class="min-w-0 space-y-1">
                <p class="font-semibold">Pengajuan Tidak Dapat Dilanjutkan</p>
                <p class="leading-relaxed text-amber-900">
                    Tidak ada anggota keluarga berstatus aktif yang dapat
                    diajukan sebagai pemohon surat.
                </p>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <div
                v-if="formErrors.document_type_public_id"
                role="alert"
                class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900"
            >
                <AlertCircle
                    class="mt-0.5 size-5 shrink-0 text-red-700"
                    aria-hidden="true"
                />
                <p>{{ formErrors.document_type_public_id }}</p>
            </div>

            <section
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-slate-900">
                        Pemohon &amp; Keperluan
                    </h2>
                    <p class="text-sm text-slate-600">
                        Pilih anggota keluarga aktif tanpa perlu mengetik ulang
                        biodata kependudukan.
                    </p>
                </div>

                <FormField
                    id="applicant_resident_public_id"
                    label="Pemohon (Anggota KK Aktif)"
                    :error="formErrors.applicant_resident_public_id"
                    required
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Select
                            v-model="form.applicant_resident_public_id"
                            :disabled="!canSubmitForm || form.processing"
                        >
                            <SelectTrigger
                                :id="id"
                                class="min-h-11 w-full rounded-xl bg-white"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            >
                                <SelectValue
                                    placeholder="Pilih anggota keluarga"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="applicant in props.applicants"
                                    :key="applicant.public_id"
                                    :value="applicant.public_id"
                                >
                                    {{ applicant.full_name }} ({{
                                        familyRelationshipLabel(
                                            applicant.family_relationship,
                                        )
                                    }}
                                    - {{ applicant.nik.masked }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </template>
                </FormField>

                <FormField
                    id="purpose"
                    label="Keperluan Surat"
                    :error="formErrors.purpose"
                    hint="Jelaskan tujuan penggunaan surat, maksimal 255 karakter."
                    required
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Textarea
                            :id="id"
                            v-model="form.purpose"
                            rows="3"
                            maxlength="255"
                            placeholder="Contoh: Persyaratan pengajuan kredit atau administrasi sekolah"
                            class="rounded-xl"
                            :disabled="!canSubmitForm || form.processing"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                            required
                        />
                    </template>
                </FormField>
            </section>

            <section
                v-if="props.fields.length > 0"
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-slate-900">
                        Rincian Keterangan Surat
                    </h2>
                    <p class="text-sm text-slate-600">
                        Lengkapi informasi tambahan sesuai jenis surat yang
                        dipilih.
                    </p>
                </div>

                <div class="space-y-4">
                    <FormField
                        v-for="field in props.fields"
                        :id="`field_values.${field.key}`"
                        :key="field.key"
                        :label="field.label"
                        :required="field.is_required"
                        :error="fieldError(field.key)"
                        :hint="fieldHint(field)"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                v-if="field.input_type === 'textarea'"
                                :id="id"
                                v-model="form.field_values[field.key]"
                                rows="3"
                                :required="field.is_required"
                                :maxlength="field.max_length ?? undefined"
                                class="rounded-xl"
                                :disabled="!canSubmitForm || form.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />

                            <Select
                                v-else-if="field.input_type === 'select'"
                                v-model="form.field_values[field.key]"
                                :disabled="!canSubmitForm || form.processing"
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
                                v-model="form.field_values[field.key]"
                                :type="resolveInputType(field.input_type)"
                                :inputmode="
                                    field.input_type === 'number'
                                        ? 'decimal'
                                        : undefined
                                "
                                :required="field.is_required"
                                :maxlength="field.max_length ?? undefined"
                                class="min-h-11 rounded-xl"
                                :disabled="!canSubmitForm || form.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>
                </div>
            </section>

            <section
                v-if="props.document_type.attachment_policy !== 'none'"
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div class="grid gap-1.5" data-field="attachments">
                    <Label
                        for="attachments-input"
                        class="flex items-center gap-1 text-sm font-medium text-slate-900"
                    >
                        <span>Lampiran Dokumen Pendukung</span>
                        <span
                            v-if="isAttachmentRequired"
                            class="text-red-600"
                            aria-hidden="true"
                        >
                            *
                        </span>
                        <span v-if="isAttachmentRequired" class="sr-only">
                            wajib
                        </span>
                    </Label>

                    <p class="text-xs leading-relaxed text-slate-600">
                        {{
                            isAttachmentRequired
                                ? 'Wajib mengunggah minimal 1 berkas persyaratan (dapat difoto langsung dari kamera HP).'
                                : 'Opsional, unggah foto atau berkas pendukung bila diperlukan.'
                        }}
                    </p>

                    <FileUpload
                        id="attachments-input"
                        v-model="form.attachments"
                        :rules="props.upload_rules"
                        :progress="form.progress?.percentage ?? null"
                        :disabled="!canSubmitForm || form.processing"
                        :error="attachmentError"
                        :accept-capture="true"
                    />
                </div>
            </section>

            <div
                class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end"
            >
                <Link
                    :href="indexDocuments().url"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-auto"
                >
                    Batal
                </Link>

                <Button
                    type="submit"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                    :disabled="!canSubmitForm || form.processing"
                >
                    <Spinner v-if="form.processing" />
                    <span>
                        {{
                            form.processing
                                ? 'Mengirim Pengajuan...'
                                : 'Kirim Pengajuan Surat'
                        }}
                    </span>
                </Button>
            </div>
        </form>
    </div>
</template>
