<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { RotateCcw, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { DataTable, DateLabel, StatusBadge } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    index as indexPengurusDocuments,
    show as showPengurusDocument,
} from '@/routes/pengurus/dokumen';
import type {
    DocumentRequestStatus,
    PengurusDokumenIndexProps,
} from '@/types/pages/Dokumen';
import type { DataTableColumn } from '@/types/shared';

type QueueStatusFilter = 'perlu_tindakan' | 'semua' | DocumentRequestStatus;

const STATUS_TABS: readonly { key: QueueStatusFilter; label: string }[] = [
    { key: 'perlu_tindakan', label: 'Perlu Tindakan' },
    { key: 'diajukan', label: 'Diajukan' },
    { key: 'perlu_perbaikan', label: 'Perlu Perbaikan' },
    { key: 'diverifikasi', label: 'Diverifikasi' },
    { key: 'disetujui', label: 'Disetujui' },
    { key: 'dicetak', label: 'Dicetak' },
    { key: 'siap_diambil', label: 'Siap Diambil' },
    { key: 'diambil', label: 'Selesai' },
    { key: 'ditolak', label: 'Ditolak' },
    { key: 'semua', label: 'Semua' },
];

const COLUMNS: DataTableColumn[] = [
    {
        key: 'applicant',
        label: 'Pemohon & KK',
        class: 'w-[24%] align-top whitespace-normal',
    },
    {
        key: 'document',
        label: 'Jenis & Keperluan',
        class: 'w-[28%] align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status & Nomor Surat',
        class: 'w-[22%] align-top whitespace-normal',
    },
    {
        key: 'created_at',
        label: 'Diajukan',
        class: 'w-[14%] align-top whitespace-nowrap',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'w-[12%] align-top whitespace-nowrap',
    },
];

const props = defineProps<PengurusDokumenIndexProps>();

const searchQuery = ref(props.filters.q);
const isLoading = ref(false);

watch(
    () => props.filters.q,
    (nextQ) => {
        searchQuery.value = nextQ;
    },
);

const hasSearchQuery = computed(() => props.filters.q.trim() !== '');
const hasModifiedFilter = computed(
    () => hasSearchQuery.value || props.filters.status !== 'perlu_tindakan',
);

const emptyDescription = computed(() => {
    if (hasSearchQuery.value) {
        return 'Tidak ada pengajuan surat yang cocok dengan kata kunci dan status yang dipilih. Coba ubah kata kunci atau pilih status lain.';
    }

    if (props.filters.status === 'perlu_tindakan') {
        return 'Saat ini tidak ada pengajuan surat yang menunggu tindakan Anda. Pilih tab status lain atau Semua untuk melihat riwayat pengajuan.';
    }

    return 'Belum ada pengajuan surat dengan status ini.';
});

function statusCount(key: QueueStatusFilter): number {
    return props.status_counts[key] ?? 0;
}

function applyFilters(status: QueueStatusFilter, q: string): void {
    const query: Record<string, string> = { status };
    const trimmed = q.trim();

    if (trimmed !== '') {
        query.q = trimmed;
    }

    router.get(indexPengurusDocuments().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            isLoading.value = true;
        },
        onFinish: () => {
            isLoading.value = false;
        },
    });
}

function selectStatus(status: QueueStatusFilter): void {
    applyFilters(status, searchQuery.value);
}

function submitSearch(): void {
    applyFilters(props.filters.status, searchQuery.value);
}

function clearSearch(): void {
    searchQuery.value = '';
    applyFilters(props.filters.status, '');
}

function resetToAll(): void {
    searchQuery.value = '';
    applyFilters('semua', '');
}
</script>

<template>
    <Head title="Antrian Pengajuan Surat" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Antrian Pengajuan Surat
            </h1>
            <p class="text-sm text-slate-600">
                Verifikasi, persetujuan, cetak PDF resmi, dan pemantauan
                pengajuan surat warga.
            </p>
        </header>

        <DataTable
            :items="props.requests"
            :columns="COLUMNS"
            row-key="public_id"
            empty-title="Tidak ada pengajuan surat pada filter ini"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <div
                        role="group"
                        aria-label="Filter status pengajuan surat"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <button
                            v-for="tab in STATUS_TABS"
                            :key="tab.key"
                            type="button"
                            :aria-pressed="props.filters.status === tab.key"
                            :disabled="isLoading"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:opacity-60 sm:text-sm"
                            :class="
                                props.filters.status === tab.key
                                    ? 'border-[#047857] bg-[#047857] text-white'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                            "
                            @click="selectStatus(tab.key)"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-semibold tabular-nums"
                                :class="
                                    props.filters.status === tab.key
                                        ? 'bg-white text-[#047857]'
                                        : 'bg-slate-100 text-slate-700'
                                "
                            >
                                {{ statusCount(tab.key) }}
                            </span>
                        </button>
                    </div>

                    <form
                        class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-end"
                        @submit.prevent="submitSearch"
                    >
                        <div class="grid min-w-0 flex-1 gap-1.5">
                            <Label
                                for="pengurus-dokumen-q"
                                class="text-sm font-medium text-slate-900"
                            >
                                Cari Pengajuan
                            </Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="pengurus-dokumen-q"
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Cari nama pemohon, jenis surat, keperluan, atau nomor surat..."
                                    class="min-h-11 rounded-xl pl-9"
                                />
                            </div>
                        </div>

                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center"
                        >
                            <Button
                                type="submit"
                                :disabled="isLoading"
                                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                            >
                                <Spinner v-if="isLoading" />
                                <span>Cari</span>
                            </Button>

                            <Button
                                v-if="
                                    hasSearchQuery || searchQuery.trim() !== ''
                                "
                                type="button"
                                variant="outline"
                                :disabled="isLoading"
                                class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                                @click="clearSearch"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                                <span>Hapus Kata Kunci</span>
                            </Button>
                        </div>
                    </form>
                </div>
            </template>

            <template #empty-action>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <Button
                        v-if="hasSearchQuery"
                        type="button"
                        variant="outline"
                        :disabled="isLoading"
                        class="min-h-11 rounded-xl border-slate-200 bg-white"
                        @click="clearSearch"
                    >
                        Hapus Pencarian
                    </Button>
                    <Button
                        v-if="
                            props.filters.status !== 'semua' ||
                            hasModifiedFilter
                        "
                        type="button"
                        variant="outline"
                        :disabled="isLoading"
                        class="min-h-11 rounded-xl border-slate-200 bg-white"
                        @click="resetToAll"
                    >
                        Lihat Semua Pengajuan
                    </Button>
                </div>
            </template>

            <template #cell-applicant="{ row }">
                <div class="min-w-0 space-y-1">
                    <p class="font-semibold break-words text-slate-900">
                        {{ row.applicant_name }}
                    </p>
                    <p
                        class="text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.household_address }}
                    </p>
                </div>
            </template>

            <template #cell-document="{ row }">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800"
                        >
                            {{ row.jenis.code }}
                        </span>
                        <span class="font-medium break-words text-slate-900">
                            {{ row.jenis.name }}
                        </span>
                        <span
                            v-if="row.kind === 'salinan'"
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-blue-700"
                        >
                            Salinan
                        </span>
                    </div>
                    <p
                        class="line-clamp-2 text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.purpose }}
                    </p>
                </div>
            </template>

            <template #cell-status="{ row }">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <StatusBadge module="surat" :status="row.status" />
                        <span
                            v-if="row.forwarded_to_rw_at !== null"
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-blue-700"
                        >
                            Diteruskan RW/Desa
                        </span>
                    </div>
                    <p
                        class="text-xs break-all tabular-nums"
                        :class="
                            row.letter_number
                                ? 'font-mono font-medium text-slate-800'
                                : 'text-slate-500'
                        "
                    >
                        {{ row.letter_number ?? '-' }}
                    </p>
                    <p
                        v-if="row.printed_count > 0"
                        class="text-xs font-medium text-slate-600 tabular-nums"
                    >
                        Dicetak {{ row.printed_count }}x
                    </p>
                </div>
            </template>

            <template #cell-created_at="{ row }">
                <DateLabel
                    :value="row.created_at"
                    show-time
                    class="text-xs text-slate-700"
                />
            </template>

            <template #cell-actions="{ row }">
                <Link
                    :href="showPengurusDocument(row.public_id).url"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-800 transition-colors hover:border-[#047857] hover:bg-emerald-50/50 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    Periksa / Detail
                </Link>
            </template>

            <template #mobile-card="{ row }">
                <div class="min-w-0 space-y-3">
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0 flex-1 space-y-1">
                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ row.applicant_name }}
                            </p>
                            <p
                                class="text-xs leading-relaxed break-words text-slate-600"
                            >
                                {{ row.household_address }}
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-1.5 sm:shrink-0 sm:justify-end"
                        >
                            <StatusBadge module="surat" :status="row.status" />
                            <span
                                v-if="row.kind === 'salinan'"
                                class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-blue-700"
                            >
                                Salinan
                            </span>
                            <span
                                v-if="row.forwarded_to_rw_at !== null"
                                class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-blue-700"
                            >
                                Diteruskan RW/Desa
                            </span>
                        </div>
                    </div>

                    <div
                        class="space-y-1 border-t border-slate-100 pt-3 text-xs"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-800"
                            >
                                {{ row.jenis.code }}
                            </span>
                            <span
                                class="text-sm font-medium break-words text-slate-900"
                            >
                                {{ row.jenis.name }}
                            </span>
                        </div>
                        <p class="leading-relaxed break-words text-slate-600">
                            {{ row.purpose }}
                        </p>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2"
                    >
                        <div class="min-w-0">
                            <dt class="font-medium text-slate-500">
                                Nomor Surat
                            </dt>
                            <dd
                                class="mt-0.5 break-all tabular-nums"
                                :class="
                                    row.letter_number
                                        ? 'font-mono font-medium text-slate-900'
                                        : 'text-slate-600'
                                "
                            >
                                {{ row.letter_number ?? '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="font-medium text-slate-500">
                                Tanggal Pengajuan
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                <DateLabel :value="row.created_at" show-time />
                            </dd>
                        </div>

                        <div v-if="row.printed_count > 0" class="min-w-0">
                            <dt class="font-medium text-slate-500">
                                Jumlah Cetak
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-slate-900 tabular-nums"
                            >
                                {{ row.printed_count }} kali
                            </dd>
                        </div>
                    </dl>

                    <div class="border-t border-slate-100 pt-3">
                        <Link
                            :href="showPengurusDocument(row.public_id).url"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-800 transition-colors hover:border-[#047857] hover:bg-emerald-50/50 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            Periksa / Detail
                        </Link>
                    </div>
                </div>
            </template>
        </DataTable>
    </div>
</template>
