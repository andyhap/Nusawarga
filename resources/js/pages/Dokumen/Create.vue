<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    index as indexDocuments,
    store as storeDocument,
} from '@/routes/dokumen';
import type { DokumenCreateProps } from '@/types/pages/Dokumen';

const props = defineProps<DokumenCreateProps>();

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

function onFilesChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.attachments = input.files ? Array.from(input.files) : [];
}

function submit(): void {
    form.post(storeDocument().url, {
        forceFormData: true,
    });
}
</script>

<template>
    <Head :title="`Ajukan ${props.document_type.name}`" />

    <div class="mx-auto max-w-3xl space-y-6 p-4 md:p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    Ajukan {{ props.document_type.name }}
                </h1>
                <p
                    v-if="props.document_type.description"
                    class="text-sm text-slate-600"
                >
                    {{ props.document_type.description }}
                </p>
            </div>
            <Link
                :href="indexDocuments().url"
                class="text-sm text-emerald-700 hover:underline"
            >
                Kembali
            </Link>
        </div>

        <form
            class="space-y-4 rounded-xl border border-slate-200 bg-white p-5"
            @submit.prevent="submit"
        >
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">
                    Pemohon (Anggota KK Aktif)
                </label>
                <select
                    v-model="form.applicant_resident_public_id"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    required
                >
                    <option
                        v-for="resident in props.applicants"
                        :key="resident.public_id"
                        :value="resident.public_id"
                    >
                        {{ resident.full_name }} ({{ resident.nik.masked }})
                    </option>
                </select>
                <p
                    v-if="form.errors.applicant_resident_public_id"
                    class="mt-1 text-xs text-red-600"
                >
                    {{ form.errors.applicant_resident_public_id }}
                </p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">
                    Keperluan
                </label>
                <input
                    v-model="form.purpose"
                    type="text"
                    maxlength="255"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    required
                />
                <p v-if="form.errors.purpose" class="mt-1 text-xs text-red-600">
                    {{ form.errors.purpose }}
                </p>
            </div>

            <div
                v-for="field in props.fields"
                :key="field.key"
                class="space-y-1"
            >
                <label class="block text-sm font-medium text-slate-800">
                    {{ field.label }}
                    <span v-if="field.is_required" class="text-red-600">*</span>
                </label>
                <textarea
                    v-if="field.input_type === 'textarea'"
                    v-model="form.field_values[field.key]"
                    :required="field.is_required"
                    :maxlength="field.max_length ?? undefined"
                    rows="3"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
                <select
                    v-else-if="field.input_type === 'select'"
                    v-model="form.field_values[field.key]"
                    :required="field.is_required"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                    <option value="">Pilih {{ field.label }}</option>
                    <option
                        v-for="option in field.options ?? []"
                        :key="option"
                        :value="option"
                    >
                        {{ option }}
                    </option>
                </select>
                <input
                    v-else
                    v-model="form.field_values[field.key]"
                    :type="
                        field.input_type === 'date'
                            ? 'date'
                            : field.input_type === 'number'
                              ? 'number'
                              : 'text'
                    "
                    :required="field.is_required"
                    :maxlength="field.max_length ?? undefined"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
                <p
                    v-if="form.errors[`field_values.${field.key}`]"
                    class="text-xs text-red-600"
                >
                    {{ form.errors[`field_values.${field.key}`] }}
                </p>
            </div>

            <div v-if="props.document_type.attachment_policy !== 'none'">
                <label class="mb-1 block text-sm font-medium text-slate-800">
                    Lampiran
                    <span
                        v-if="
                            props.document_type.attachment_policy === 'required'
                        "
                        class="text-red-600"
                    >
                        *
                    </span>
                </label>
                <input
                    type="file"
                    multiple
                    class="block w-full text-sm text-slate-600"
                    @change="onFilesChange"
                />
                <p class="mt-1 text-xs text-slate-500">
                    Maksimal {{ props.upload_rules.max_files }} file, ukuran
                    maks. {{ props.upload_rules.max_kb }} KB per file.
                </p>
                <p
                    v-if="form.errors.attachments"
                    class="mt-1 text-xs text-red-600"
                >
                    {{ form.errors.attachments }}
                </p>
            </div>

            <div class="pt-2">
                <Button
                    type="submit"
                    :disabled="!props.can.submit || form.processing"
                >
                    Kirim Pengajuan
                </Button>
            </div>
        </form>
    </div>
</template>
