<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    index as indexPengurusDocuments,
    show as showPengurusDocument,
} from '@/routes/pengurus/dokumen';
import type { PengurusDokumenIndexProps } from '@/types/pages/Dokumen';

const props = defineProps<PengurusDokumenIndexProps>();
const searchQuery = ref(props.filters.q);

const tabs = [
    { key: 'perlu_tindakan', label: 'Perlu Tindakan' },
    { key: 'diajukan', label: 'Diajukan' },
    { key: 'diverifikasi', label: 'Diverifikasi' },
    { key: 'disetujui', label: 'Disetujui' },
    { key: 'dicetak', label: 'Dicetak' },
    { key: 'siap_diambil', label: 'Siap Diambil' },
    { key: 'diambil', label: 'Diambil' },
    { key: 'semua', label: 'Semua' },
];

function filterBy(status: string): void {
    router.get(
        indexPengurusDocuments().url,
        { status, q: searchQuery.value },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Antrian Pengajuan Surat" />

    <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
        <header>
            <h1 class="text-xl font-semibold text-slate-900">
                Antrian Pengajuan Surat
            </h1>
            <p class="text-sm text-slate-600">
                Verifikasi, persetujuan, dan pemantauan surat warga.
            </p>
        </header>

        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="rounded-lg border px-3 py-1.5 text-xs font-medium"
                :class="
                    props.filters.status === tab.key
                        ? 'border-emerald-700 bg-emerald-700 text-white'
                        : 'border-slate-200 bg-white text-slate-700'
                "
                @click="filterBy(tab.key)"
            >
                {{ tab.label }} ({{ props.status_counts[tab.key] ?? 0 }})
            </button>
        </div>

        <form
            class="flex gap-2"
            @submit.prevent="filterBy(props.filters.status)"
        >
            <input
                v-model="searchQuery"
                type="search"
                placeholder="Cari nama pemohon atau nomor surat..."
                class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
            />
        </form>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div
                v-if="props.requests.data.length === 0"
                class="p-8 text-center text-sm text-slate-500"
            >
                Tidak ada pengajuan surat pada filter ini.
            </div>
            <div v-else class="divide-y divide-slate-200">
                <Link
                    v-for="item in props.requests.data"
                    :key="item.public_id"
                    :href="showPengurusDocument(item.public_id).url"
                    class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-slate-50"
                >
                    <div>
                        <div class="text-sm font-semibold text-slate-900">
                            {{ item.jenis.name }} — {{ item.applicant_name }}
                        </div>
                        <div class="text-xs text-slate-600">
                            {{ item.purpose }} · {{ item.household_address }}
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
                        {{ item.status }}
                    </span>
                </Link>
            </div>
        </section>
    </div>
</template>
