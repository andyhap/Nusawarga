<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    index as indexDocumentTypes,
    update as updateDocumentType,
} from '@/routes/pengurus/jenis-surat';
import { sync as syncFieldsRoute } from '@/routes/pengurus/jenis-surat/fields';
import { store as storeTemplateRoute } from '@/routes/pengurus/jenis-surat/templates';
import type {
    AttachmentPolicy,
    DocumentFieldInputType,
    PengurusJenisSuratEditProps,
} from '@/types/pages/Dokumen';

const props = defineProps<PengurusJenisSuratEditProps>();

const policyLabels: Record<AttachmentPolicy, string> = {
    none: 'Tidak ada',
    optional: 'Opsional',
    required: 'Wajib',
};

const infoForm = useForm({
    code: props.document_type.code,
    name: props.document_type.name,
    description: props.document_type.description ?? '',
    attachment_policy: props.document_type.attachment_policy,
    is_active: props.document_type.is_active,
});

const fieldsForm = useForm<{
    fields: Array<{
        key: string;
        label: string;
        input_type: DocumentFieldInputType;
        options: string[];
        options_text: string;
        is_required: boolean;
        max_length: number | null;
        sort_order: number;
    }>;
}>({
    fields: props.fields.map((field) => ({
        key: field.key,
        label: field.label,
        input_type: field.input_type,
        options: field.options ?? [],
        options_text: (field.options ?? []).join(', '),
        is_required: field.is_required,
        max_length: field.max_length,
        sort_order: field.sort_order,
    })),
});

const templateForm = useForm({
    body_html: props.current_template?.body_html ?? '',
});

const submitInfo = () => {
    infoForm.put(updateDocumentType(props.document_type.public_id).url, {
        preserveScroll: true,
    });
};

const addField = () => {
    fieldsForm.fields.push({
        key: '',
        label: '',
        input_type: 'text',
        options: [],
        options_text: '',
        is_required: false,
        max_length: 150,
        sort_order: fieldsForm.fields.length + 1,
    });
};

const removeField = (index: number) => {
    fieldsForm.fields.splice(index, 1);
};

const submitFields = () => {
    fieldsForm
        .transform((data) => ({
            fields: data.fields.map((field, idx) => ({
                key: field.key,
                label: field.label,
                input_type: field.input_type,
                options:
                    field.input_type === 'select'
                        ? field.options_text
                              .split(',')
                              .map((s) => s.trim())
                              .filter((s) => s.length > 0)
                        : null,
                is_required: field.is_required,
                max_length: field.max_length,
                sort_order: idx + 1,
            })),
        }))
        .put(syncFieldsRoute(props.document_type.public_id).url, {
            preserveScroll: true,
        });
};

const insertPlaceholder = (token: string) => {
    templateForm.body_html = `${templateForm.body_html}${token}`;
};

const loadVersionIntoEditor = (bodyHtml: string) => {
    templateForm.body_html = bodyHtml;
};

const submitTemplate = () => {
    templateForm.post(storeTemplateRoute(props.document_type.public_id).url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Kelola ${props.document_type.name}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-xl font-semibold">
                    {{ props.document_type.name }} ({{
                        props.document_type.code
                    }})
                </h1>
                <p class="text-sm text-muted-foreground">
                    Versi templat aktif: v{{
                        props.document_type.current_template_version ?? 0
                    }}
                    · Contoh nomor:
                    <span class="font-mono">{{
                        props.preview_letter_number
                    }}</span>
                </p>
            </div>
            <Link
                :href="indexDocumentTypes().url"
                class="inline-flex h-9 items-center rounded-md border px-3 text-sm font-medium hover:bg-accent"
            >
                Kembali ke Daftar
            </Link>
        </div>

        <section
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <h2 class="text-base font-semibold">Informasi & Lampiran</h2>
            <form
                class="grid grid-cols-1 gap-3 md:grid-cols-2"
                @submit.prevent="submitInfo"
            >
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="edit-code"
                        >Kode</label
                    >
                    <input
                        id="edit-code"
                        v-model="infoForm.code"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 font-mono text-sm"
                    />
                    <p
                        v-if="infoForm.errors.code"
                        class="text-xs text-destructive"
                    >
                        {{ infoForm.errors.code }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="edit-name"
                        >Nama</label
                    >
                    <input
                        id="edit-name"
                        v-model="infoForm.name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                    <p
                        v-if="infoForm.errors.name"
                        class="text-xs text-destructive"
                    >
                        {{ infoForm.errors.name }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="edit-policy"
                        >Kebijakan Lampiran</label
                    >
                    <select
                        id="edit-policy"
                        v-model="infoForm.attachment_policy"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="policy in props.attachment_policies"
                            :key="policy"
                            :value="policy"
                        >
                            {{ policyLabels[policy] }}
                        </option>
                    </select>
                    <p class="text-xs text-muted-foreground">
                        Maks. {{ props.upload_rules.max_files }} file,
                        masing-masing
                        {{ Math.round(props.upload_rules.max_kb / 1024) }} MB
                        ({{
                            props.upload_rules.mimes.join(', ').toUpperCase()
                        }}).
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="edit-desc"
                        >Deskripsi</label
                    >
                    <input
                        id="edit-desc"
                        v-model="infoForm.description"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="md:col-span-2">
                    <Button
                        v-if="props.can.update"
                        type="submit"
                        :disabled="infoForm.processing"
                    >
                        Simpan Informasi
                    </Button>
                </div>
            </form>
        </section>

        <section
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Field Tambahan</h2>
                <Button
                    v-if="props.can.manage_fields"
                    size="sm"
                    variant="outline"
                    type="button"
                    @click="addField"
                >
                    Tambah Field
                </Button>
            </div>

            <form class="flex flex-col gap-3" @submit.prevent="submitFields">
                <div
                    v-for="(field, index) in fieldsForm.fields"
                    :key="index"
                    class="grid grid-cols-1 gap-2 rounded-md border p-3 md:grid-cols-6"
                >
                    <input
                        v-model="field.key"
                        placeholder="key_field"
                        class="h-9 rounded-md border bg-background px-2 font-mono text-xs"
                    />
                    <input
                        v-model="field.label"
                        placeholder="Label Field"
                        class="h-9 rounded-md border bg-background px-2 text-xs md:col-span-2"
                    />
                    <select
                        v-model="field.input_type"
                        class="h-9 rounded-md border bg-background px-2 text-xs"
                    >
                        <option
                            v-for="type in props.input_types"
                            :key="type"
                            :value="type"
                        >
                            {{ type }}
                        </option>
                    </select>
                    <label class="flex items-center gap-1.5 text-xs">
                        <input v-model="field.is_required" type="checkbox" />
                        Wajib
                    </label>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        @click="removeField(index)"
                    >
                        Hapus
                    </Button>
                    <input
                        v-if="field.input_type === 'select'"
                        v-model="field.options_text"
                        placeholder="Opsi dipisahkan koma (mis. Baru, Perpanjangan)"
                        class="h-9 rounded-md border bg-background px-2 text-xs md:col-span-6"
                    />
                </div>

                <p
                    v-if="fieldsForm.errors.fields"
                    class="text-xs text-destructive"
                >
                    {{ fieldsForm.errors.fields }}
                </p>

                <div>
                    <Button
                        v-if="props.can.manage_fields"
                        type="submit"
                        :disabled="fieldsForm.processing"
                    >
                        Simpan Daftar Field
                    </Button>
                </div>
            </form>
        </section>

        <section
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <div>
                <h2 class="text-base font-semibold">Templat Isi Surat</h2>
                <p class="text-xs text-muted-foreground">
                    Menyimpan templat akan membuat versi baru tanpa mengubah
                    versi lama yang sudah digunakan.
                </p>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="placeholder in props.placeholders"
                    :key="placeholder.key"
                    type="button"
                    class="rounded border px-2 py-0.5 font-mono text-xs hover:bg-accent"
                    :title="placeholder.label"
                    @click="insertPlaceholder(placeholder.token)"
                >
                    {{ placeholder.token }}
                </button>
            </div>

            <form class="flex flex-col gap-3" @submit.prevent="submitTemplate">
                <textarea
                    v-model="templateForm.body_html"
                    rows="10"
                    class="rounded-md border bg-background p-3 font-mono text-xs"
                />
                <p
                    v-if="templateForm.errors.body_html"
                    class="text-xs text-destructive"
                >
                    {{ templateForm.errors.body_html }}
                </p>
                <div>
                    <Button
                        v-if="props.can.save_template"
                        type="submit"
                        :disabled="templateForm.processing"
                    >
                        Simpan sebagai Versi Baru
                    </Button>
                </div>
            </form>

            <div
                v-if="props.template_versions.length > 0"
                class="flex flex-col gap-2 border-t pt-3"
            >
                <h3 class="text-sm font-medium">Riwayat Versi Templat</h3>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="version in props.template_versions"
                        :key="version.id"
                        size="sm"
                        :variant="version.is_current ? 'default' : 'outline'"
                        type="button"
                        @click="loadVersionIntoEditor(version.body_html)"
                    >
                        v{{ version.version }}
                        {{ version.is_current ? '(Aktif)' : '' }}
                    </Button>
                </div>
            </div>
        </section>

        <section
            class="flex flex-col gap-3 rounded-lg border bg-card p-4 shadow-xs"
        >
            <h2 class="text-base font-semibold">Pratinjau Contoh</h2>
            <div class="rounded-md border bg-white p-6 text-slate-900">
                <div class="mb-4 border-b pb-3 text-center">
                    <div class="text-sm font-bold uppercase">
                        {{ props.letterhead.rt_name }}
                        {{ props.letterhead.rw_name }} ·
                        {{ props.letterhead.kelurahan_name }}
                    </div>
                    <div class="text-xs">
                        {{ props.letterhead.kecamatan_name }},
                        {{ props.letterhead.kabupaten_name }}
                    </div>
                    <div class="text-xs text-slate-600">
                        {{ props.letterhead.letterhead_address }}
                    </div>
                </div>
                <!-- preview_html sudah disanitasi HTMLPurifier dan nilai placeholder di-escape di server -->
                <div
                    class="prose prose-sm max-w-none"
                    v-html="props.preview_html"
                />
            </div>
        </section>
    </div>
</template>
