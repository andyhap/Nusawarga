<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    commit as commitImport,
    validate as validateImport,
} from '@/routes/pengurus/impor';
import type { PengurusImporIndexProps } from '@/types/pages/Warga';

const props = defineProps<PengurusImporIndexProps>();

const credentialDownloaded = ref(false);

const uploadForm = useForm<{
    file: File | null;
}>({
    file: null,
});

const commitForm = useForm<{
    batch_public_id: string;
    file?: File | null;
}>({
    batch_public_id: '',
});

const credentialStatusLabels: Record<string, string> = {
    tersedia: 'Belum diunduh',
    diunduh: 'Sudah diunduh',
    kedaluwarsa: 'Kedaluwarsa',
};

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement | null;
    uploadForm.file = input?.files?.[0] ?? null;
    uploadForm.clearErrors();
};

const submitValidate = () => {
    uploadForm.post(validateImport().url, {
        forceFormData: true,
        preserveScroll: true,
    });
};

const submitCommit = () => {
    if (!props.validation?.batch_public_id) {
        return;
    }

    commitForm.batch_public_id = props.validation.batch_public_id;
    commitForm.post(commitImport().url, {
        preserveScroll: true,
    });
};

const markCredentialDownloaded = () => {
    credentialDownloaded.value = true;
};
</script>

<template>
    <Head title="Impor Data Awal Warga" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-xl font-semibold">Impor Data Awal Warga</h1>
                <p class="text-sm text-muted-foreground">
                    Unggah data KK dan anggota dari Excel (.xlsx) atau CSV
                    (.csv). Proses terdiri dari validasi lalu penyimpanan
                    transaksional.
                </p>
            </div>
            <a
                :href="props.template_url"
                class="inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-4 text-sm font-medium shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground"
            >
                Unduh Templat Excel
            </a>
        </div>

        <section
            v-if="props.import_result"
            class="flex flex-col gap-3 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-emerald-950"
        >
            <div>
                <h2 class="text-base font-semibold">Impor Berhasil Disimpan</h2>
                <p class="text-sm">
                    {{ props.import_result.households_count }} KK ({{
                        props.import_result.residents_count
                    }}
                    warga) dan {{ props.import_result.accounts_count }} akun KK
                    berhasil dibuat dari
                    <span class="font-medium">{{
                        props.import_result.original_filename
                    }}</span
                    >.
                </p>
            </div>

            <div
                class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950"
            >
                <p class="font-medium">
                    Peringatan keamanan: file kredensial (username dan kata
                    sandi sementara) hanya dapat diunduh satu kali dalam
                    {{ props.limits.credential_ttl_minutes }} menit, lalu
                    otomatis dihapus dari server.
                </p>
                <p class="mt-1 text-xs">
                    Batas waktu unduh:
                    {{ props.import_result.credential_expires_at }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    v-if="!credentialDownloaded"
                    :href="props.import_result.credential_download_url"
                    class="inline-flex h-9 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                    @click="markCredentialDownloaded"
                >
                    Unduh File Kredensial (Sekali)
                </a>
                <span v-else class="text-sm font-medium text-emerald-900">
                    Permintaan unduh kredensial sudah dijalankan. Tautan tidak
                    dapat dipakai ulang.
                </span>
            </div>
        </section>

        <section class="flex flex-col gap-4 rounded-lg border bg-card p-4">
            <div>
                <h2 class="text-base font-semibold">
                    Langkah 1 — Unggah &amp; Validasi File
                </h2>
                <p class="text-sm text-muted-foreground">
                    Format didukung:
                    {{ props.limits.allowed_extensions.join(', ') }} · Maksimal
                    {{ props.limits.max_file_mb }} MB dan
                    {{ props.limits.max_rows }} baris.
                </p>
            </div>

            <form
                class="flex flex-col gap-3 sm:flex-row sm:items-end"
                @submit.prevent="submitValidate"
            >
                <div class="flex flex-1 flex-col gap-1.5">
                    <label for="import-file" class="text-sm font-medium">
                        Pilih file Excel/CSV
                    </label>
                    <input
                        id="import-file"
                        type="file"
                        accept=".xlsx,.csv"
                        class="block w-full rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:rounded-sm file:border-0 file:bg-secondary file:px-2.5 file:py-1 file:text-xs file:font-medium"
                        @change="onFileChange"
                    />
                    <p
                        v-if="uploadForm.errors.file"
                        class="text-xs text-destructive"
                    >
                        {{ uploadForm.errors.file }}
                    </p>
                </div>

                <Button
                    type="submit"
                    :disabled="uploadForm.processing || !uploadForm.file"
                >
                    {{
                        uploadForm.processing
                            ? 'Memvalidasi...'
                            : 'Validasi File'
                    }}
                </Button>
            </form>

            <details class="text-xs text-muted-foreground">
                <summary class="cursor-pointer font-medium">
                    Lihat urutan kolom templat ({{ props.columns.length }}
                    kolom)
                </summary>
                <p class="mt-2 font-mono break-words">
                    {{ props.columns.join(', ') }}
                </p>
            </details>
        </section>

        <section
            v-if="props.validation"
            class="flex flex-col gap-4 rounded-lg border bg-card p-4"
        >
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-base font-semibold">
                        Langkah 2 — Hasil Validasi
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        File: {{ props.validation.original_filename }}
                    </p>
                </div>
                <span
                    class="inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="
                        props.validation.valid
                            ? 'bg-emerald-100 text-emerald-900'
                            : 'bg-red-100 text-red-900'
                    "
                >
                    {{
                        props.validation.valid
                            ? 'Siap Diimpor'
                            : 'Ditemukan Kesalahan'
                    }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-md border p-3">
                    <p class="text-xs text-muted-foreground">Total Baris</p>
                    <p class="text-lg font-semibold">
                        {{ props.validation.summary.total_rows }}
                    </p>
                </div>
                <div class="rounded-md border p-3">
                    <p class="text-xs text-muted-foreground">Jumlah KK</p>
                    <p class="text-lg font-semibold">
                        {{ props.validation.summary.households_count }}
                    </p>
                </div>
                <div class="rounded-md border p-3">
                    <p class="text-xs text-muted-foreground">Baris Valid</p>
                    <p class="text-lg font-semibold text-emerald-700">
                        {{ props.validation.summary.valid_rows }}
                    </p>
                </div>
                <div class="rounded-md border p-3">
                    <p class="text-xs text-muted-foreground">Baris Error</p>
                    <p class="text-lg font-semibold text-red-700">
                        {{ props.validation.summary.error_rows }}
                    </p>
                </div>
            </div>

            <div
                v-if="props.validation.file_errors.length > 0"
                class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-900"
            >
                <p class="font-medium">Kesalahan struktur file:</p>
                <ul class="mt-1 list-disc pl-5">
                    <li
                        v-for="(err, idx) in props.validation.file_errors"
                        :key="idx"
                    >
                        {{ err }}
                    </li>
                </ul>
            </div>

            <div
                v-if="props.validation.row_errors.length > 0"
                class="flex flex-col gap-2"
            >
                <p class="text-sm font-medium text-red-800">
                    Perbaiki seluruh baris berikut lalu unggah ulang. Commit
                    tidak dapat dilakukan selama masih ada error.
                </p>
                <div class="overflow-x-auto rounded-md border">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-3 py-2">Baris</th>
                                <th class="px-3 py-2">No. KK</th>
                                <th class="px-3 py-2">NIK</th>
                                <th class="px-3 py-2">Nama</th>
                                <th class="px-3 py-2">Kesalahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="row in props.validation.row_errors"
                                :key="row.row_number"
                                class="bg-red-50/40 align-top"
                            >
                                <td class="px-3 py-2 font-mono font-medium">
                                    {{ row.row_number }}
                                </td>
                                <td class="px-3 py-2 font-mono text-xs">
                                    {{ row.kk_masked ?? '—' }}
                                </td>
                                <td class="px-3 py-2 font-mono text-xs">
                                    {{ row.nik_masked ?? '—' }}
                                </td>
                                <td class="px-3 py-2">
                                    {{ row.full_name ?? '—' }}
                                </td>
                                <td class="px-3 py-2">
                                    <ul
                                        class="list-disc pl-4 text-xs text-red-900"
                                    >
                                        <li
                                            v-for="(msg, idx) in row.messages"
                                            :key="idx"
                                        >
                                            {{ msg }}
                                        </li>
                                    </ul>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                v-if="
                    props.validation.valid && props.validation.batch_public_id
                "
                class="flex flex-col gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-muted-foreground">
                    Seluruh data valid. Lanjutkan ke Langkah 3 untuk menyimpan
                    data dan membuat akun KK dalam satu transaksi.
                </p>
                <div class="flex flex-col items-end gap-1">
                    <Button
                        type="button"
                        :disabled="commitForm.processing"
                        @click="submitCommit"
                    >
                        {{
                            commitForm.processing
                                ? 'Menyimpan...'
                                : 'Simpan & Buat Akun KK'
                        }}
                    </Button>
                    <p
                        v-if="
                            commitForm.errors.batch_public_id ||
                            commitForm.errors.file
                        "
                        class="text-xs text-destructive"
                    >
                        {{
                            commitForm.errors.batch_public_id ??
                            commitForm.errors.file
                        }}
                    </p>
                </div>
            </div>
        </section>

        <section
            v-if="props.recent_batches.length > 0"
            class="flex flex-col gap-3 rounded-lg border bg-card p-4"
        >
            <h2 class="text-base font-semibold">Riwayat Impor Terakhir</h2>
            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50 text-xs uppercase">
                        <tr>
                            <th class="px-3 py-2">File</th>
                            <th class="px-3 py-2">KK / Warga</th>
                            <th class="px-3 py-2">Waktu</th>
                            <th class="px-3 py-2">File Kredensial</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="batch in props.recent_batches"
                            :key="batch.public_id"
                        >
                            <td class="px-3 py-2 font-medium">
                                {{ batch.original_filename }}
                            </td>
                            <td class="px-3 py-2">
                                {{ batch.households_count }} KK ·
                                {{ batch.residents_count }} warga
                            </td>
                            <td class="px-3 py-2 text-xs text-muted-foreground">
                                {{ batch.committed_at ?? '—' }}
                            </td>
                            <td class="px-3 py-2 text-xs">
                                {{
                                    credentialStatusLabels[
                                        batch.credential_status
                                    ] ?? batch.credential_status
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
