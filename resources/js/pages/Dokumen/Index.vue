<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    create as createDocument,
    index as indexDocuments,
    show as showDocument,
} from '@/routes/dokumen';
import type {
    DocumentRequestStatus,
    DokumenIndexProps,
} from '@/types/pages/Dokumen';

const props = defineProps<DokumenIndexProps>();

const statusLabels: Record<DocumentRequestStatus, string> = {
    diajukan: 'Diajukan',
    perlu_perbaikan: 'Perlu Perbaikan',
    diverifikasi: 'Diverifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    dibatalkan: 'Dibatalkan',
    dicetak: 'Dicetak',
    siap_diambil: 'Siap Diambil',
    diambil: 'Diambil',
};

function applyFilter(status: string): void {
    router.get(
        indexDocuments().url,
        { status },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Surat Saya" />

    <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Surat Saya</h1>
                <p class="text-sm text-slate-600">
                    Riwayat pengajuan surat untuk KK Anda.
                </p>
            </div>
        </header>

        <section
            v-if="props.can.create && props.document_types.length > 0"
            class="rounded-xl border border-slate-200 bg-white p-4"
        >
            <h2 class="mb-3 text-sm font-semibold text-slate-800">
                Ajukan Surat Baru
            </h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="docType in props.document_types"
                    :key="docType.public_id"
                    :href="createDocument(docType.public_id).url"
                    class="rounded-lg border border-slate-200 p-3 transition hover:border-emerald-600 hover:bg-emerald-50/40"
                >
                    <div class="text-xs font-medium text-emerald-700">
                        {{ docType.code }}
                    </div>
                    <div class="mt-0.5 text-sm font-semibold text-slate-900">
                        {{ docType.name }}
                    </div>
                    <p
                        v-if="docType.description"
                        class="mt-1 text-xs text-slate-600"
                    >
                        {{ docType.description }}
                    </p>
                </Link>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-800">
                    Daftar Pengajuan
                </h2>
                <select
                    :value="props.filters.status"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    @change="
                        applyFilter(($event.target as HTMLSelectElement).value)
                    "
                >
                    <option value="semua">Semua status</option>
                    <option
                        v-for="(label, key) in statusLabels"
                        :key="key"
                        :value="key"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div
                v-if="props.requests.data.length === 0"
                class="py-8 text-center text-sm text-slate-500"
            >
                Belum ada pengajuan surat.
            </div>

            <div v-else class="divide-y divide-slate-200">
                <Link
                    v-for="item in props.requests.data"
                    :key="item.public_id"
                    :href="showDocument(item.public_id).url"
                    class="flex flex-wrap items-center justify-between gap-2 py-3 hover:bg-slate-50"
                >
                    <div>
                        <div class="text-sm font-medium text-slate-900">
                            {{ item.jenis.name }} — {{ item.applicant_name }}
                        </div>
                        <div class="text-xs text-slate-600">
                            {{ item.purpose }}
                        </div>
                        <div
                            v-if="item.letter_number"
                            class="mt-0.5 text-xs font-medium text-emerald-700"
                        >
                            No. {{ item.letter_number }}
                        </div>
                    </div>
                    <span
                        class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"
                    >
                        {{ statusLabels[item.status] }}
                    </span>
                </Link>
            </div>
        </section>
    </div>
</template>
