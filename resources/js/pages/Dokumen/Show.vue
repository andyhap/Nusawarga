<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    cancel as cancelDocument,
    copy as requestCopyDocument,
    index as indexDocuments,
    preview as previewDocument,
    update as updateDocument,
} from '@/routes/dokumen';
import type { DokumenShowProps } from '@/types/pages/Dokumen';

const props = defineProps<DokumenShowProps>();

const initialFieldValues: Record<string, string> = {};

for (const item of props.pengajuan.fields) {
    initialFieldValues[item.key] = item.value ?? '';
}

const resubmitForm = useForm<{
    purpose: string;
    field_values: Record<string, string>;
    attachments: File[];
    remove_attachment_ids: string[];
}>({
    purpose: props.pengajuan.purpose,
    field_values: initialFieldValues,
    attachments: [],
    remove_attachment_ids: [],
});

function onFilesChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    resubmitForm.attachments = input.files ? Array.from(input.files) : [];
}

function submitRevision(): void {
    resubmitForm
        .transform((data) => ({
            ...data,
            _method: 'PUT',
        }))
        .post(updateDocument(props.pengajuan.public_id).url, {
            forceFormData: true,
        });
}

const copyForm = useForm({
    purpose: '',
});

function submitCopyRequest(): void {
    copyForm.post(requestCopyDocument(props.pengajuan.public_id).url, {
        preserveScroll: true,
        onSuccess: () => copyForm.reset(),
    });
}

function submitCancel(): void {
    router.post(cancelDocument(props.pengajuan.public_id).url);
}
</script>

<template>
    <Head :title="`Detail ${props.pengajuan.jenis.name}`" />

    <div class="mx-auto max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    {{ props.pengajuan.jenis.name }}
                </h1>
                <p class="text-sm text-slate-600">
                    Status:
                    <strong class="text-slate-900">{{
                        props.pengajuan.status
                    }}</strong>
                    <span v-if="props.pengajuan.letter_number">
                        · No. {{ props.pengajuan.letter_number }}
                    </span>
                </p>
            </div>
            <Link
                :href="indexDocuments().url"
                class="text-sm text-emerald-700 hover:underline"
            >
                Kembali ke Surat Saya
            </Link>
        </div>

        <div
            v-if="props.pengajuan.pickup_instructions"
            class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"
        >
            <div class="font-semibold">Surat Siap Diambil</div>
            <p class="mt-1">{{ props.pengajuan.pickup_instructions }}</p>
        </div>

        <div
            v-if="props.pengajuan.status_note"
            class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
        >
            <div class="font-semibold">Catatan Pengurus</div>
            <p class="mt-1">{{ props.pengajuan.status_note }}</p>
        </div>

        <section
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5"
        >
            <h2 class="text-sm font-semibold text-slate-800">Data Pengajuan</h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Pemohon</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.pemohon.nama }} ({{
                            props.pengajuan.pemohon.nik.masked
                        }})
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Keperluan</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.purpose }}
                    </dd>
                </div>
                <div v-for="field in props.pengajuan.fields" :key="field.key">
                    <dt class="text-slate-500">{{ field.label }}</dt>
                    <dd class="font-medium text-slate-900">
                        {{ field.value ?? '—' }}
                    </dd>
                </div>
            </dl>

            <div v-if="props.pengajuan.lampiran.length > 0" class="pt-2">
                <h3 class="text-xs font-semibold text-slate-500 uppercase">
                    Lampiran
                </h3>
                <ul class="mt-1 space-y-1 text-sm">
                    <li v-for="file in props.pengajuan.lampiran" :key="file.id">
                        <a
                            :href="file.url"
                            class="text-emerald-700 hover:underline"
                        >
                            {{ file.original_name }} ({{ file.size_kb }} KB)
                        </a>
                    </li>
                </ul>
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
                <a
                    v-if="props.can.preview"
                    :href="previewDocument(props.pengajuan.public_id).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center rounded-md border border-emerald-700 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50"
                >
                    Lihat Pratinjau PDF (Watermark)
                </a>
                <Button
                    v-if="props.can.cancel"
                    variant="outline"
                    @click="submitCancel"
                >
                    Batalkan Pengajuan
                </Button>
            </div>
        </section>

        <section
            v-if="props.can.request_copy"
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5"
        >
            <h2 class="text-sm font-semibold text-slate-800">
                Minta Salinan Surat
            </h2>
            <form class="space-y-3" @submit.prevent="submitCopyRequest">
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-slate-800"
                    >
                        Keperluan Salinan
                    </label>
                    <input
                        v-model="copyForm.purpose"
                        type="text"
                        maxlength="255"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <p
                        v-if="copyForm.errors.purpose"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ copyForm.errors.purpose }}
                    </p>
                </div>
                <Button type="submit" :disabled="copyForm.processing">
                    Ajukan Salinan
                </Button>
            </form>
        </section>

        <section
            v-if="props.can.resubmit && props.form_schema"
            class="space-y-4 rounded-xl border border-slate-200 bg-white p-5"
        >
            <h2 class="text-sm font-semibold text-slate-800">
                Perbaiki dan Kirim Ulang
            </h2>
            <form class="space-y-4" @submit.prevent="submitRevision">
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-slate-800"
                    >
                        Keperluan
                    </label>
                    <input
                        v-model="resubmitForm.purpose"
                        type="text"
                        maxlength="255"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        required
                    />
                </div>
                <div
                    v-for="field in props.form_schema.fields"
                    :key="field.key"
                    class="space-y-1"
                >
                    <label class="block text-sm font-medium text-slate-800">
                        {{ field.label }}
                    </label>
                    <input
                        v-model="resubmitForm.field_values[field.key]"
                        type="text"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>
                <div v-if="props.form_schema.attachment_policy !== 'none'">
                    <label
                        class="mb-1 block text-sm font-medium text-slate-800"
                    >
                        Tambah Lampiran Baru
                    </label>
                    <input
                        type="file"
                        multiple
                        class="block w-full text-sm"
                        @change="onFilesChange"
                    />
                </div>
                <Button type="submit" :disabled="resubmitForm.processing">
                    Kirim Ulang Pengajuan
                </Button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">
                Riwayat Status
            </h2>
            <ol class="space-y-2 text-sm">
                <li
                    v-for="(item, idx) in props.pengajuan.timeline"
                    :key="idx"
                    class="border-l-2 border-slate-200 pl-3"
                >
                    <div class="font-medium text-slate-900">
                        {{ item.action }} · {{ item.actor_label }}
                    </div>
                    <div v-if="item.note" class="text-slate-600">
                        {{ item.note }}
                    </div>
                    <div class="text-xs text-slate-500">{{ item.at }}</div>
                </li>
            </ol>
        </section>
    </div>
</template>
