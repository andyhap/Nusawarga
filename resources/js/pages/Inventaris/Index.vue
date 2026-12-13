<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Info,
    Package,
    RotateCcw,
    Search,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    EmptyState,
    StatusBadge,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    index as indexInventaris,
    show as showInventaris,
} from '@/routes/inventaris';
import { cancel as cancelLoan } from '@/routes/peminjaman';
import type {
    InventarisIndexProps,
    ResidentInventoryLoanItem,
} from '@/types/pages/Inventaris';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<InventarisIndexProps>();

const activeTab = ref<'katalog' | 'peminjaman'>(props.filters.tab);
const isLoading = ref(false);

const filterForm = reactive({
    q: props.filters.q,
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
});

watch(
    () => props.filters,
    (next) => {
        activeTab.value = next.tab;
        filterForm.q = next.q;
        filterForm.start_date = next.start_date;
        filterForm.end_date = next.end_date;
    },
    { deep: true },
);

watch(
    () => filterForm.start_date,
    (nextStart) => {
        if (
            nextStart &&
            filterForm.end_date &&
            filterForm.end_date < nextStart
        ) {
            filterForm.end_date = nextStart;
        }
    },
);

const loanColumns: DataTableColumn[] = [
    {
        key: 'item_name',
        label: 'Barang',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'dates',
        label: 'Rentang Tanggal',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'quantity',
        label: 'Jumlah',
        class: 'align-top whitespace-nowrap tabular-nums',
    },
    {
        key: 'purpose',
        label: 'Keperluan',
        class: 'max-w-xs align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'notes',
        label: 'Catatan & Pengembalian',
        class: 'max-w-xs align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-nowrap',
    },
];

const hasCatalogSearch = computed(() => props.filters.q.trim() !== '');

const catalogEmptyTitle = computed(() =>
    hasCatalogSearch.value
        ? 'Barang tidak ditemukan'
        : 'Belum ada barang inventaris aktif',
);

const catalogEmptyDescription = computed(() =>
    hasCatalogSearch.value
        ? 'Tidak ada barang yang cocok dengan kata kunci pencarian Anda.'
        : `Barang inventaris ${rtLabel.value} yang aktif dan dapat dipinjam akan tampil di sini.`,
);

const hasCatalogPagination = computed(
    () =>
        props.items.meta.last_page > 1 ||
        props.items.links.prev !== null ||
        props.items.links.next !== null,
);

function buildFilterQuery(
    tab: 'katalog' | 'peminjaman',
): Record<string, string> {
    const query: Record<string, string> = {
        tab,
        start_date: filterForm.start_date || props.filters.start_date,
        end_date: filterForm.end_date || props.filters.end_date,
    };

    const trimmedSearch = filterForm.q.trim();
    if (trimmedSearch !== '') {
        query.q = trimmedSearch;
    }

    return query;
}

function handleTabChange(nextTab: string | number): void {
    const targetTab = nextTab === 'peminjaman' ? 'peminjaman' : 'katalog';
    activeTab.value = targetTab;

    router.get(indexInventaris().url, buildFilterQuery(targetTab), {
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

function applyCatalogFilters(): void {
    if (isLoading.value) {
        return;
    }

    router.get(indexInventaris().url, buildFilterQuery('katalog'), {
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

function resetCatalogFilters(): void {
    if (isLoading.value) {
        return;
    }

    filterForm.q = '';

    router.get(
        indexInventaris().url,
        { tab: 'katalog' },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                isLoading.value = true;
            },
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
}

function goToCatalogPage(url: string | null): void {
    if (!url || isLoading.value) {
        return;
    }

    router.get(
        url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                isLoading.value = true;
            },
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
}

const cancelTarget = ref<ResidentInventoryLoanItem | null>(null);
const cancelProcessing = ref(false);
const cancelError = ref<string | null>(null);

const cancelDescription = computed(() => {
    if (!cancelTarget.value) {
        return '';
    }

    return `Pengajuan peminjaman ${cancelTarget.value.item_name} (${cancelTarget.value.quantity} unit) untuk tanggal ${cancelTarget.value.start_date} s.d. ${cancelTarget.value.end_date} akan dibatalkan.`;
});

function requestCancelLoan(loan: ResidentInventoryLoanItem): void {
    if (!loan.can.cancel) {
        return;
    }

    cancelError.value = null;
    cancelTarget.value = loan;
}

function handleCancelDialogOpenChange(nextOpen: boolean): void {
    if (cancelProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        cancelTarget.value = null;
    }
}

function confirmCancelLoan(): void {
    if (!cancelTarget.value || cancelProcessing.value) {
        return;
    }

    cancelError.value = null;

    router.post(
        cancelLoan(cancelTarget.value.public_id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                cancelProcessing.value = true;
            },
            onSuccess: () => {
                cancelTarget.value = null;
            },
            onError: (errors) => {
                cancelTarget.value = null;
                cancelError.value =
                    (errors as Record<string, string | undefined>).status ??
                    'Pengajuan peminjaman tidak dapat dibatalkan saat ini.';
            },
            onFinish: () => {
                cancelProcessing.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Inventaris RT" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Inventaris RT
            </h1>
            <p class="text-sm text-slate-600">
                Cek ketersediaan barang inventaris {{ rtLabel }} per tanggal dan
                pantau pengajuan peminjaman Anda.
            </p>
        </header>

        <div
            v-if="!props.can.borrow"
            role="status"
            class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950"
        >
            <Info
                class="mt-0.5 size-5 shrink-0 text-blue-700"
                aria-hidden="true"
            />
            <div class="min-w-0 space-y-0.5">
                <p class="font-semibold">Peminjaman Belum Tersedia</p>
                <p class="leading-relaxed text-blue-900">
                    Akun Anda belum terhubung dengan Kartu Keluarga, sehingga
                    saat ini hanya dapat melihat ketersediaan katalog barang.
                </p>
            </div>
        </div>

        <Tabs
            :model-value="activeTab"
            class="space-y-4"
            @update:model-value="handleTabChange"
        >
            <TabsList class="w-full sm:w-fit">
                <TabsTrigger
                    value="katalog"
                    class="min-h-11 flex-1 sm:min-h-11 sm:flex-initial"
                >
                    Katalog Barang
                </TabsTrigger>
                <TabsTrigger
                    value="peminjaman"
                    class="min-h-11 flex-1 sm:min-h-11 sm:flex-initial"
                >
                    Peminjaman Saya
                </TabsTrigger>
            </TabsList>

            <TabsContent value="katalog" class="mt-0 space-y-4">
                <form
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4"
                    @submit.prevent="applyCatalogFilters"
                >
                    <div
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end"
                    >
                        <div
                            class="grid min-w-0 gap-1.5 sm:col-span-2 lg:col-span-5"
                        >
                            <Label
                                for="inventaris-filter-q"
                                class="text-sm font-medium text-slate-900"
                            >
                                Cari Barang
                            </Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="inventaris-filter-q"
                                    v-model="filterForm.q"
                                    type="search"
                                    placeholder="Cari nama atau deskripsi barang..."
                                    class="min-h-11 rounded-xl pl-9 sm:min-h-11"
                                />
                            </div>
                        </div>

                        <div class="grid min-w-0 gap-1.5 lg:col-span-2">
                            <Label
                                for="inventaris-filter-start"
                                class="text-sm font-medium text-slate-900"
                            >
                                Tanggal Mulai
                            </Label>
                            <Input
                                id="inventaris-filter-start"
                                v-model="filterForm.start_date"
                                type="date"
                                class="min-h-11 rounded-xl sm:min-h-11"
                            />
                        </div>

                        <div class="grid min-w-0 gap-1.5 lg:col-span-2">
                            <Label
                                for="inventaris-filter-end"
                                class="text-sm font-medium text-slate-900"
                            >
                                Tanggal Selesai
                            </Label>
                            <Input
                                id="inventaris-filter-end"
                                v-model="filterForm.end_date"
                                type="date"
                                :min="filterForm.start_date"
                                class="min-h-11 rounded-xl sm:min-h-11"
                            />
                        </div>

                        <div
                            class="flex flex-col gap-2 sm:col-span-2 sm:flex-row lg:col-span-3"
                        >
                            <Button
                                type="submit"
                                :disabled="isLoading"
                                class="min-h-11 flex-1 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            >
                                <Spinner v-if="isLoading" />
                                <span>Cek Ketersediaan</span>
                            </Button>

                            <Button
                                v-if="hasCatalogSearch"
                                type="button"
                                variant="outline"
                                :disabled="isLoading"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                @click="resetCatalogFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                                <span>Reset</span>
                            </Button>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-xs text-slate-600"
                    >
                        <CalendarDays
                            class="size-4 shrink-0 text-[#047857]"
                            aria-hidden="true"
                        />
                        <span>
                            Ketersediaan unit dihitung untuk periode
                            <strong class="font-semibold text-slate-900">
                                <DateLabel
                                    :value="props.filters.start_date"
                                    :show-time="false"
                                />
                            </strong>
                            s.d.
                            <strong class="font-semibold text-slate-900">
                                <DateLabel
                                    :value="props.filters.end_date"
                                    :show-time="false"
                                /> </strong
                            >.
                        </span>
                    </div>
                </form>

                <EmptyState
                    v-if="props.items.data.length === 0"
                    :icon="Package"
                    :title="catalogEmptyTitle"
                    :description="catalogEmptyDescription"
                >
                    <template v-if="hasCatalogSearch" #action>
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            @click="resetCatalogFilters"
                        >
                            Tampilkan Semua Barang
                        </Button>
                    </template>
                </EmptyState>

                <template v-else>
                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="item in props.items.data"
                            :key="item.public_id"
                            class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
                        >
                            <div class="min-w-0 space-y-3">
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <h2
                                        class="min-w-0 text-base font-semibold break-words text-slate-900"
                                    >
                                        {{ item.name }}
                                    </h2>
                                    <StatusBadge
                                        module="kondisi_barang"
                                        :status="item.condition"
                                        class="shrink-0"
                                    />
                                </div>

                                <p
                                    v-if="item.description"
                                    class="line-clamp-3 text-sm leading-relaxed break-words text-slate-600"
                                >
                                    {{ item.description }}
                                </p>
                                <p v-else class="text-sm text-slate-600">
                                    Tidak ada deskripsi tambahan.
                                </p>
                            </div>

                            <div
                                class="space-y-3 border-t border-slate-100 pt-3"
                            >
                                <div class="space-y-1">
                                    <p
                                        class="text-sm font-semibold tabular-nums"
                                        :class="
                                            item.available_units > 0
                                                ? 'text-[#047857]'
                                                : 'text-[#DC2626]'
                                        "
                                    >
                                        {{ item.available_units }} dari
                                        {{ item.total_units }} unit tersedia
                                    </p>
                                    <p
                                        class="text-xs text-slate-600 tabular-nums"
                                    >
                                        Total {{ item.total_units }} unit,
                                        {{ item.booked_units }} unit dipesan
                                    </p>
                                </div>

                                <Link
                                    :href="
                                        showInventaris(item.public_id, {
                                            query: {
                                                start_date:
                                                    props.filters.start_date,
                                                end_date:
                                                    props.filters.end_date,
                                            },
                                        }).url
                                    "
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#047857] px-4 text-sm font-medium text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none"
                                >
                                    Lihat &amp; Ajukan Pinjam
                                </Link>
                            </div>
                        </article>
                    </div>

                    <div
                        class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs text-slate-600 sm:text-sm">
                            Menampilkan halaman
                            {{ props.items.meta.current_page }} dari
                            {{ props.items.meta.last_page }} ({{
                                props.items.meta.total
                            }}
                            barang)
                        </p>

                        <div
                            v-if="hasCatalogPagination"
                            class="flex items-center gap-2"
                        >
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!props.items.links.prev || isLoading"
                                @click="goToCatalogPage(props.items.links.prev)"
                            >
                                <ChevronLeft
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>Sebelumnya</span>
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!props.items.links.next || isLoading"
                                @click="goToCatalogPage(props.items.links.next)"
                            >
                                <span>Berikutnya</span>
                                <ChevronRight
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </Button>
                        </div>
                    </div>
                </template>
            </TabsContent>

            <TabsContent value="peminjaman" class="mt-0 space-y-4">
                <div
                    v-if="cancelError"
                    role="alert"
                    class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-950"
                >
                    <AlertCircle
                        class="mt-0.5 size-5 shrink-0 text-[#DC2626]"
                        aria-hidden="true"
                    />
                    <p class="min-w-0 leading-relaxed">{{ cancelError }}</p>
                </div>

                <DataTable
                    :items="props.my_loans"
                    :columns="loanColumns"
                    row-key="public_id"
                    empty-title="Belum ada riwayat peminjaman"
                    empty-description="Pengajuan peminjaman barang inventaris RT untuk KK Anda akan ditampilkan di sini."
                >
                    <template #empty-action>
                        <Button
                            type="button"
                            class="min-h-11 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                            @click="handleTabChange('katalog')"
                        >
                            Lihat Katalog Barang
                        </Button>
                    </template>

                    <template #cell-item_name="{ row }">
                        <p class="font-semibold text-slate-900">
                            {{ row.item_name }}
                        </p>
                    </template>

                    <template #cell-dates="{ row }">
                        <div class="text-sm text-slate-800">
                            <DateLabel
                                :value="row.start_date"
                                :show-time="false"
                            />
                            <span> s.d. </span>
                            <DateLabel
                                :value="row.end_date"
                                :show-time="false"
                            />
                        </div>
                    </template>

                    <template #cell-quantity="{ row }">
                        <span class="font-medium text-slate-900">
                            {{ row.quantity }} unit
                        </span>
                    </template>

                    <template #cell-purpose="{ row }">
                        <p class="text-sm break-words text-slate-700">
                            {{ row.purpose }}
                        </p>
                    </template>

                    <template #cell-status="{ row }">
                        <StatusBadge module="peminjaman" :status="row.status" />
                    </template>

                    <template #cell-notes="{ row }">
                        <div class="space-y-2 text-xs text-slate-700">
                            <p
                                v-if="row.decision_note"
                                class="leading-relaxed break-words"
                            >
                                <span class="font-semibold text-slate-900">
                                    Catatan pengurus:
                                </span>
                                {{ row.decision_note }}
                            </p>

                            <div
                                v-if="row.return_condition || row.return_note"
                                class="space-y-1"
                            >
                                <div
                                    v-if="row.return_condition"
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span class="font-semibold text-slate-900">
                                        Kondisi kembali:
                                    </span>
                                    <StatusBadge
                                        module="kondisi_barang"
                                        :status="row.return_condition"
                                    />
                                </div>
                                <p
                                    v-if="row.return_note"
                                    class="leading-relaxed break-words"
                                >
                                    <span class="font-semibold text-slate-900">
                                        Catatan kembali:
                                    </span>
                                    {{ row.return_note }}
                                </p>
                            </div>

                            <span
                                v-if="
                                    !row.decision_note &&
                                    !row.return_condition &&
                                    !row.return_note
                                "
                                class="text-slate-500"
                            >
                                -
                            </span>
                        </div>
                    </template>

                    <template #cell-actions="{ row }">
                        <Button
                            v-if="row.can.cancel"
                            type="button"
                            variant="destructive"
                            class="min-h-11 rounded-xl bg-[#DC2626] px-3.5 text-white hover:bg-red-700"
                            @click="requestCancelLoan(row)"
                        >
                            Batalkan
                        </Button>
                        <span v-else class="text-slate-500">-</span>
                    </template>

                    <template #mobile-card="{ row }">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-0.5">
                                    <p
                                        class="text-base font-semibold break-words text-slate-900"
                                    >
                                        {{ row.item_name }}
                                    </p>
                                    <p
                                        class="text-xs font-medium text-slate-600 tabular-nums"
                                    >
                                        {{ row.quantity }} unit
                                    </p>
                                </div>

                                <StatusBadge
                                    module="peminjaman"
                                    :status="row.status"
                                    class="shrink-0"
                                />
                            </div>

                            <dl
                                class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs"
                            >
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <dt class="shrink-0 text-slate-600">
                                        Tanggal
                                    </dt>
                                    <dd
                                        class="text-right font-medium text-slate-900"
                                    >
                                        <DateLabel
                                            :value="row.start_date"
                                            :show-time="false"
                                        />
                                        <span> s.d. </span>
                                        <DateLabel
                                            :value="row.end_date"
                                            :show-time="false"
                                        />
                                    </dd>
                                </div>

                                <div class="space-y-1">
                                    <dt class="text-slate-600">Keperluan</dt>
                                    <dd
                                        class="text-sm break-words text-slate-800"
                                    >
                                        {{ row.purpose }}
                                    </dd>
                                </div>
                            </dl>

                            <div
                                v-if="
                                    row.decision_note ||
                                    row.return_condition ||
                                    row.return_note
                                "
                                class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700"
                            >
                                <p
                                    v-if="row.decision_note"
                                    class="leading-relaxed break-words"
                                >
                                    <span class="font-semibold text-slate-900">
                                        Catatan pengurus:
                                    </span>
                                    {{ row.decision_note }}
                                </p>

                                <div
                                    v-if="row.return_condition"
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span class="font-semibold text-slate-900">
                                        Kondisi kembali:
                                    </span>
                                    <StatusBadge
                                        module="kondisi_barang"
                                        :status="row.return_condition"
                                    />
                                </div>

                                <p
                                    v-if="row.return_note"
                                    class="leading-relaxed break-words"
                                >
                                    <span class="font-semibold text-slate-900">
                                        Catatan kembali:
                                    </span>
                                    {{ row.return_note }}
                                </p>
                            </div>

                            <div
                                v-if="row.can.cancel"
                                class="border-t border-slate-100 pt-3"
                            >
                                <Button
                                    type="button"
                                    variant="destructive"
                                    class="min-h-11 w-full rounded-xl bg-[#DC2626] text-white hover:bg-red-700"
                                    @click="requestCancelLoan(row)"
                                >
                                    Batalkan
                                </Button>
                            </div>
                        </div>
                    </template>
                </DataTable>
            </TabsContent>
        </Tabs>

        <ConfirmDialog
            :open="cancelTarget !== null"
            title="Batalkan Pengajuan Peminjaman?"
            :description="cancelDescription"
            confirm-label="Ya, Batalkan"
            cancel-label="Tutup"
            variant="destructive"
            :processing="cancelProcessing"
            @update:open="handleCancelDialogOpenChange"
            @confirm="confirmCancelLoan"
        />
    </div>
</template>
