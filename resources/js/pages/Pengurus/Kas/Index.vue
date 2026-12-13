<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownLeft,
    ArrowUpRight,
    BookOpen,
    Calendar,
    ExternalLink,
    Lock,
    Plus,
    RotateCcw,
    Wallet,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import {
    DataTable,
    DateLabel,
    FileUpload,
    FormField,
    Money,
    MoneyInput,
    MonthLabel,
} from '@/components/shared';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { index as kasIndex, store as kasStore } from '@/routes/pengurus/kas';
import type {
    CashDirection,
    CashEntryRow,
    CashEntrySource,
    PengurusKasIndexProps,
} from '@/types/pages/Keuangan';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const ALL_SENTINEL = 'semua';
const UMUM_SENTINEL = 'umum';

const SOURCE_META: Record<
    CashEntrySource,
    { label: string; className: string }
> = {
    iuran: {
        label: 'Iuran',
        className: 'border-blue-200 bg-blue-50 text-blue-700',
    },
    manual: {
        label: 'Manual',
        className: 'border-slate-200 bg-slate-100 text-slate-700',
    },
    pembalik: {
        label: 'Pembalik',
        className: 'border-amber-200 bg-amber-100 text-amber-800',
    },
};

const props = defineProps<PengurusKasIndexProps>();

const filterForm = reactive<{
    month: string;
    post: string;
    direction: 'semua' | CashDirection;
    category: string;
}>({
    month: props.filters.month,
    post: props.filters.post !== '' ? props.filters.post : ALL_SENTINEL,
    direction: props.filters.direction,
    category:
        props.filters.category !== '' ? props.filters.category : ALL_SENTINEL,
});

watch(
    () => props.filters,
    (next) => {
        filterForm.month = next.month;
        filterForm.post = next.post !== '' ? next.post : ALL_SENTINEL;
        filterForm.direction = next.direction;
        filterForm.category =
            next.category !== '' ? next.category : ALL_SENTINEL;
    },
    { deep: true },
);

const selectablePosts = computed(() =>
    props.posts.filter((post) => post.public_id !== null),
);

const filterCategories = computed(() => {
    if (filterForm.direction === 'semua') {
        return props.categories;
    }

    return props.categories.filter(
        (category) => category.direction === filterForm.direction,
    );
});

const hasActiveFilters = computed(
    () =>
        props.filters.post !== ALL_SENTINEL ||
        props.filters.direction !== 'semua' ||
        props.filters.category !== '',
);

const hasReversibleRows = computed(() =>
    props.entries.data.some((entry) => entry.can.reverse),
);

const columns = computed<DataTableColumn[]>(() => {
    const base: DataTableColumn[] = [
        {
            key: 'entry_date',
            label: 'Tanggal',
            class: 'w-[12%] align-top whitespace-nowrap',
        },
        {
            key: 'post_category',
            label: 'Pos & Kategori',
            class: 'w-[16%] align-top whitespace-normal',
        },
        {
            key: 'description',
            label: 'Keterangan & Sumber',
            class: 'w-[28%] align-top whitespace-normal',
        },
        {
            key: 'amount',
            label: 'Nominal',
            align: 'right',
            class: 'w-[14%] align-top whitespace-nowrap',
        },
        {
            key: 'running_balance',
            label: 'Saldo Berjalan',
            align: 'right',
            class: 'w-[14%] align-top whitespace-nowrap',
        },
        {
            key: 'meta',
            label: 'Nota & Pencatat',
            class: 'w-[16%] align-top whitespace-normal',
        },
    ];

    if (hasReversibleRows.value) {
        base.push({
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            class: 'w-[12%] align-top whitespace-nowrap',
        });
    }

    return base;
});

const emptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Tidak ada entri kas yang cocok'
        : 'Belum ada entri kas pada bulan ini',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Ubah atau atur ulang filter pos, arah, atau kategori untuk melihat catatan lainnya.'
        : 'Catatan pemasukan iuran dan transaksi kas manual pada periode terpilih akan tampil di sini.',
);

function buildFilterQuery(state: {
    month: string;
    post: string;
    direction: 'semua' | CashDirection;
    category: string;
}): Record<string, string> {
    const query: Record<string, string> = {};

    if (/^\d{4}-\d{2}$/.test(state.month.trim())) {
        query.month = state.month.trim();
    }

    if (state.post !== '' && state.post !== ALL_SENTINEL) {
        query.post = state.post;
    }

    if (state.direction !== 'semua') {
        query.direction = state.direction;
    }

    // Backend expects empty string or omitted parameter when no category is chosen.
    if (state.category !== '' && state.category !== ALL_SENTINEL) {
        query.category = state.category;
    }

    return query;
}

function applyFilters(): void {
    router.get(kasIndex().url, buildFilterQuery(filterForm), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function handleMonthChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const nextMonth = target.value.trim();

    if (/^\d{4}-\d{2}$/.test(nextMonth)) {
        filterForm.month = nextMonth;
        applyFilters();
    }
}

function handlePostChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    filterForm.post = value;
    applyFilters();
}

function handleDirectionChange(value: unknown): void {
    if (value !== 'semua' && value !== 'masuk' && value !== 'keluar') {
        return;
    }

    filterForm.direction = value;

    if (value !== 'semua' && filterForm.category !== ALL_SENTINEL) {
        const stillValid = props.categories.some(
            (cat) =>
                cat.public_id === filterForm.category &&
                cat.direction === value,
        );

        if (!stillValid) {
            filterForm.category = ALL_SENTINEL;
        }
    }

    applyFilters();
}

function handleCategoryChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    filterForm.category = value;
    applyFilters();
}

function resetFilters(): void {
    filterForm.post = ALL_SENTINEL;
    filterForm.direction = 'semua';
    filterForm.category = ALL_SENTINEL;

    router.get(
        kasIndex().url,
        buildFilterQuery({
            month: filterForm.month,
            post: ALL_SENTINEL,
            direction: 'semua',
            category: ALL_SENTINEL,
        }),
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

const entryDialogOpen = ref(false);
const reversalTarget = ref<CashEntryRow | null>(null);

const entryForm = useForm<{
    entry_date: string;
    direction: CashDirection;
    dues_type_public_id: string;
    category_public_id: string;
    amount: number | null;
    description: string;
    receipt_files: File[];
}>({
    entry_date: props.today,
    direction: 'masuk',
    dues_type_public_id: UMUM_SENTINEL,
    category_public_id: '',
    amount: null,
    description: '',
    receipt_files: [],
});

const entryErrors = computed(
    () => entryForm.errors as Record<string, string | undefined>,
);

const isReversalMode = computed(() => reversalTarget.value !== null);

const filteredDialogCategories = computed(() =>
    props.categories.filter(
        (category) => category.direction === entryForm.direction,
    ),
);

function openCreateDialog(): void {
    if (!props.can.create || entryForm.processing) {
        return;
    }

    reversalTarget.value = null;
    entryForm.clearErrors();
    entryForm.entry_date = props.today;
    entryForm.direction = 'masuk';
    entryForm.dues_type_public_id = UMUM_SENTINEL;
    entryForm.category_public_id = '';
    entryForm.amount = null;
    entryForm.description = '';
    entryForm.receipt_files = [];
    entryDialogOpen.value = true;
}

function openReversalDialog(row: CashEntryRow): void {
    if (!row.can.reverse || entryForm.processing) {
        return;
    }

    reversalTarget.value = row;
    entryForm.clearErrors();
    entryForm.entry_date = props.today;
    entryForm.direction = row.direction === 'masuk' ? 'keluar' : 'masuk';
    entryForm.dues_type_public_id = row.post_public_id ?? UMUM_SENTINEL;
    entryForm.category_public_id = row.category_public_id ?? '';
    entryForm.amount = row.amount;
    entryForm.description = '';
    entryForm.receipt_files = [];
    entryDialogOpen.value = true;
}

function handleEntryDialogOpenChange(nextOpen: boolean): void {
    if (entryForm.processing && !nextOpen) {
        return;
    }

    entryDialogOpen.value = nextOpen;

    if (!nextOpen) {
        reversalTarget.value = null;
        entryForm.clearErrors();
    }
}

function setDialogDirection(direction: CashDirection): void {
    if (entryForm.processing || entryForm.direction === direction) {
        return;
    }

    entryForm.direction = direction;
    entryForm.clearErrors('direction', 'category_public_id');

    const matchesDirection = props.categories.some(
        (cat) =>
            cat.public_id === entryForm.category_public_id &&
            cat.direction === direction,
    );

    if (!matchesDirection) {
        entryForm.category_public_id = '';
    }
}

function handleDialogPostChange(value: unknown): void {
    if (typeof value === 'string') {
        entryForm.dues_type_public_id = value;
        entryForm.clearErrors('dues_type_public_id');
    }
}

function handleDialogCategoryChange(value: unknown): void {
    if (typeof value === 'string') {
        entryForm.category_public_id = value;
        entryForm.clearErrors('category_public_id');
    }
}

function submitEntry(): void {
    if (entryForm.processing) {
        return;
    }

    entryForm.clearErrors();

    if (!isReversalMode.value) {
        if (entryForm.category_public_id === '') {
            entryForm.setError(
                'category_public_id',
                'Kategori transaksi wajib dipilih.',
            );
            void nextTick(() => focusFirstError(entryErrors.value));

            return;
        }

        if (entryForm.amount === null || entryForm.amount < 1) {
            entryForm.setError(
                'amount',
                'Nominal transaksi harus lebih dari Rp 0.',
            );
            void nextTick(() => focusFirstError(entryErrors.value));

            return;
        }
    }

    entryForm
        .transform((data) => {
            if (reversalTarget.value) {
                return {
                    reverses_entry_public_id: reversalTarget.value.public_id,
                    entry_date: data.entry_date,
                    description: data.description.trim(),
                    direction: null,
                    amount: null,
                    category_public_id: null,
                    dues_type_public_id: reversalTarget.value.post_public_id,
                };
            }

            return {
                reverses_entry_public_id: null,
                entry_date: data.entry_date,
                direction: data.direction,
                amount: data.amount,
                dues_type_public_id:
                    data.dues_type_public_id === UMUM_SENTINEL
                        ? null
                        : data.dues_type_public_id,
                category_public_id:
                    data.category_public_id === ''
                        ? null
                        : data.category_public_id,
                description: data.description.trim(),
                receipt: data.receipt_files[0] ?? null,
            };
        })
        .post(kasStore().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                entryDialogOpen.value = false;
                reversalTarget.value = null;
                entryForm.reset();
                entryForm.receipt_files = [];
            },
            onError: () => {
                void nextTick(() => focusFirstError(entryErrors.value));
            },
        });
}
</script>

<template>
    <Head title="Buku Kas" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Buku Kas
                </h1>
                <p class="text-sm text-slate-600">
                    Catatan mutasi kas {{ rtLabel }} yang bersifat permanen
                    (append-only) beserta saldo per pos dan bukti nota.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Catat Transaksi Kas</span>
            </Button>
        </header>

        <section
            aria-label="Ringkasan saldo kas dan periode terpilih"
            class="grid grid-cols-1 gap-4 lg:grid-cols-12"
        >
            <div
                class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-5"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-slate-600">
                            Saldo Total Kas
                        </p>
                        <p
                            class="text-2xl font-bold tracking-tight text-[#047857] sm:text-3xl"
                        >
                            <Money :amount="props.balances.total_balance" />
                        </p>
                    </div>
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                        aria-hidden="true"
                    >
                        <Wallet class="size-5" />
                    </div>
                </div>
                <p class="text-xs text-slate-600">
                    Akumulasi saldo bersih seluruh pos kas dari server.
                </p>
            </div>

            <div
                class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-7"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"
                            aria-hidden="true"
                        >
                            <Calendar class="size-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-600">
                                Ringkasan Periode Terpilih
                            </p>
                            <p class="text-base font-bold text-slate-900">
                                <MonthLabel
                                    :value="props.month_summary.month"
                                />
                            </p>
                        </div>
                    </div>

                    <span
                        v-if="props.month_summary.is_locked"
                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800"
                    >
                        <Lock class="size-3.5" aria-hidden="true" />
                        <span>Bulan Terkunci</span>
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-3 py-1 text-xs font-medium text-[#047857]"
                    >
                        Periode Terbuka
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div
                        class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3"
                    >
                        <p class="text-xs font-medium text-slate-600">
                            Saldo Awal Bulan
                        </p>
                        <p class="mt-0.5 text-lg font-bold text-[#047857]">
                            <Money
                                :amount="props.month_summary.opening_balance"
                            />
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3"
                    >
                        <p class="text-xs font-medium text-slate-600">
                            Saldo Akhir Bulan
                        </p>
                        <p class="mt-0.5 text-lg font-bold text-[#047857]">
                            <Money
                                :amount="props.month_summary.closing_balance"
                            />
                        </p>
                    </div>
                </div>

                <p
                    v-if="props.month_summary.is_locked"
                    class="text-xs leading-relaxed text-amber-800"
                >
                    Bulan ini sudah dikunci oleh pengajuan atau penerbitan
                    laporan kas sehingga tidak menerima transaksi baru.
                </p>
            </div>
        </section>

        <section
            v-if="props.balances.by_post.length > 0"
            aria-label="Saldo per pos kas"
            class="space-y-3"
        >
            <div class="flex items-center gap-2">
                <BookOpen class="size-4 text-[#047857]" aria-hidden="true" />
                <h2 class="text-sm font-semibold text-slate-900">
                    Saldo per Pos Kas
                </h2>
            </div>

            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"
            >
                <div
                    v-for="post in props.balances.by_post"
                    :key="post.dues_type_public_id ?? 'umum'"
                    class="rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <p class="truncate text-xs font-medium text-slate-600">
                        {{ post.name }}
                    </p>
                    <p class="mt-1 text-lg font-bold text-[#047857]">
                        <Money :amount="post.balance" />
                    </p>
                </div>
            </div>
        </section>

        <DataTable
            :items="props.entries"
            :columns="columns"
            row-key="public_id"
            :empty-title="emptyTitle"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="grid gap-1.5">
                        <Label
                            for="kas-filter-month"
                            class="text-xs font-medium text-slate-700"
                        >
                            Bulan
                        </Label>
                        <Input
                            id="kas-filter-month"
                            :model-value="filterForm.month"
                            type="month"
                            class="min-h-11"
                            @change="handleMonthChange"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label
                            for="kas-filter-post"
                            class="text-xs font-medium text-slate-700"
                        >
                            Pos Kas
                        </Label>
                        <Select
                            :model-value="filterForm.post"
                            @update:model-value="handlePostChange"
                        >
                            <SelectTrigger
                                id="kas-filter-post"
                                class="min-h-11 w-full"
                            >
                                <SelectValue placeholder="Semua Pos" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="ALL_SENTINEL">
                                    Semua Pos
                                </SelectItem>
                                <SelectItem :value="UMUM_SENTINEL">
                                    Umum
                                </SelectItem>
                                <SelectItem
                                    v-for="post in selectablePosts"
                                    :key="post.public_id ?? post.name"
                                    :value="post.public_id ?? UMUM_SENTINEL"
                                >
                                    {{ post.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-1.5">
                        <Label
                            for="kas-filter-direction"
                            class="text-xs font-medium text-slate-700"
                        >
                            Arah Transaksi
                        </Label>
                        <Select
                            :model-value="filterForm.direction"
                            @update:model-value="handleDirectionChange"
                        >
                            <SelectTrigger
                                id="kas-filter-direction"
                                class="min-h-11 w-full"
                            >
                                <SelectValue placeholder="Semua Arah" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">
                                    Semua Arah
                                </SelectItem>
                                <SelectItem value="masuk">Pemasukan</SelectItem>
                                <SelectItem value="keluar">
                                    Pengeluaran
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-1.5">
                        <Label
                            for="kas-filter-category"
                            class="text-xs font-medium text-slate-700"
                        >
                            Kategori
                        </Label>
                        <div class="flex gap-2">
                            <Select
                                :model-value="filterForm.category"
                                @update:model-value="handleCategoryChange"
                            >
                                <SelectTrigger
                                    id="kas-filter-category"
                                    class="min-h-11 w-full"
                                >
                                    <SelectValue placeholder="Semua Kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="ALL_SENTINEL">
                                        Semua Kategori
                                    </SelectItem>
                                    <SelectItem
                                        v-for="cat in filterCategories"
                                        :key="cat.public_id"
                                        :value="cat.public_id"
                                    >
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <Button
                                v-if="hasActiveFilters"
                                type="button"
                                variant="outline"
                                class="min-h-11 shrink-0 rounded-xl border-slate-200 px-3"
                                aria-label="Atur ulang filter buku kas"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                            </Button>
                        </div>
                    </div>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="hasActiveFilters"
                    type="button"
                    variant="outline"
                    class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                    @click="resetFilters"
                >
                    <RotateCcw class="size-4" aria-hidden="true" />
                    <span>Tampilkan Semua Entri</span>
                </Button>
            </template>

            <template #cell-entry_date="{ row }">
                <DateLabel
                    :value="row.entry_date"
                    :show-time="false"
                    class="text-sm text-slate-900"
                />
            </template>

            <template #cell-post_category="{ row }">
                <div class="space-y-0.5">
                    <p class="text-sm font-medium text-slate-900">
                        {{ row.post_name }}
                    </p>
                    <p class="text-xs text-slate-600">
                        {{ row.category_name ?? '-' }}
                    </p>
                </div>
            </template>

            <template #cell-description="{ row }">
                <div class="space-y-1.5">
                    <p class="text-sm text-slate-900">
                        {{ row.description }}
                    </p>
                    <span
                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                        :class="SOURCE_META[row.source].className"
                    >
                        {{ SOURCE_META[row.source].label }}
                    </span>
                </div>
            </template>

            <template #cell-amount="{ row }">
                <div class="space-y-0.5 text-right">
                    <p
                        class="text-sm font-semibold"
                        :class="
                            row.direction === 'masuk'
                                ? 'text-[#047857]'
                                : 'text-red-700'
                        "
                    >
                        <span>{{ row.direction === 'masuk' ? '+' : '-' }}</span>
                        <Money :amount="row.amount" />
                    </p>
                    <p class="text-xs text-slate-600">
                        {{
                            row.direction === 'masuk'
                                ? 'Pemasukan'
                                : 'Pengeluaran'
                        }}
                    </p>
                </div>
            </template>

            <template #cell-running_balance="{ row }">
                <Money
                    :amount="row.running_balance"
                    class="text-sm font-semibold text-slate-900"
                />
            </template>

            <template #cell-meta="{ row }">
                <div class="space-y-1">
                    <p class="text-xs text-slate-600">
                        {{ row.recorded_by_name }}
                    </p>
                    <a
                        v-if="row.receipt_url"
                        :href="row.receipt_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center gap-1.5 text-xs font-medium text-[#047857] underline-offset-4 hover:underline"
                    >
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                        <span>Lihat Nota</span>
                    </a>
                </div>
            </template>

            <template #cell-actions="{ row }">
                <Button
                    v-if="row.can.reverse"
                    type="button"
                    variant="outline"
                    class="min-h-11 gap-1.5 rounded-xl border-slate-200 px-3"
                    @click="openReversalDialog(row)"
                >
                    <RotateCcw class="size-3.5" aria-hidden="true" />
                    <span>Catat Pembalik</span>
                </Button>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <DateLabel
                                    :value="row.entry_date"
                                    :show-time="false"
                                    class="text-xs font-medium text-slate-600"
                                />
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                    :class="SOURCE_META[row.source].className"
                                >
                                    {{ SOURCE_META[row.source].label }}
                                </span>
                            </div>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ row.description }}
                            </p>
                        </div>

                        <div class="shrink-0 text-right">
                            <p
                                class="text-sm font-bold"
                                :class="
                                    row.direction === 'masuk'
                                        ? 'text-[#047857]'
                                        : 'text-red-700'
                                "
                            >
                                <span>
                                    {{ row.direction === 'masuk' ? '+' : '-' }}
                                </span>
                                <Money :amount="row.amount" />
                            </p>
                            <p class="text-xs text-slate-600">
                                {{
                                    row.direction === 'masuk'
                                        ? 'Pemasukan'
                                        : 'Pengeluaran'
                                }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                    >
                        <div class="min-w-0">
                            <p class="text-slate-500">Pos Kas</p>
                            <p
                                class="mt-0.5 truncate font-medium text-slate-900"
                            >
                                {{ row.post_name }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Kategori</p>
                            <p
                                class="mt-0.5 truncate font-medium text-slate-900"
                            >
                                {{ row.category_name ?? '-' }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Saldo Berjalan</p>
                            <p class="mt-0.5 font-semibold text-slate-900">
                                <Money :amount="row.running_balance" />
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Pencatat</p>
                            <p
                                class="mt-0.5 truncate font-medium text-slate-900"
                            >
                                {{ row.recorded_by_name }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="row.receipt_url || row.can.reverse"
                        class="flex flex-wrap items-center justify-between gap-2 pt-1"
                    >
                        <a
                            v-if="row.receipt_url"
                            :href="row.receipt_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-[#047857] hover:bg-slate-50"
                        >
                            <ExternalLink class="size-4" aria-hidden="true" />
                            <span>Lihat Nota</span>
                        </a>

                        <Button
                            v-if="row.can.reverse"
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            @click="openReversalDialog(row)"
                        >
                            <RotateCcw class="size-4" aria-hidden="true" />
                            <span>Catat Pembalik</span>
                        </Button>
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog
            :open="entryDialogOpen"
            @update:open="handleEntryDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <form class="grid gap-4" @submit.prevent="submitEntry">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            {{
                                isReversalMode
                                    ? 'Catat Entri Pembalik Kas'
                                    : 'Catat Transaksi Kas'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isReversalMode
                                    ? 'Entri pembalik akan membalik nominal dan arah transaksi asal secara permanen tanpa menghapus catatan lama.'
                                    : `Catat pemasukan atau pengeluaran manual ke buku kas ${rtLabel}.`
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <Alert
                        v-if="
                            entryErrors.entry_date ||
                            entryErrors.reverses_entry_public_id
                        "
                        variant="destructive"
                        role="alert"
                        class="rounded-xl border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle class="size-4" aria-hidden="true" />
                        <AlertTitle>
                            {{
                                entryErrors.entry_date
                                    ? 'Tanggal Tidak Dapat Dicatat'
                                    : 'Entri Pembalik Ditolak'
                            }}
                        </AlertTitle>
                        <AlertDescription>
                            {{
                                entryErrors.entry_date ??
                                entryErrors.reverses_entry_public_id
                            }}
                        </AlertDescription>
                    </Alert>

                    <div
                        v-if="reversalTarget"
                        class="space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"
                    >
                        <p class="text-xs font-semibold text-amber-900">
                            Entri yang Dibalik
                        </p>
                        <p class="font-medium text-slate-900">
                            {{ reversalTarget.description }}
                        </p>
                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-700"
                        >
                            <span>
                                Pos:
                                <strong class="text-slate-900">
                                    {{ reversalTarget.post_name }}
                                </strong>
                            </span>
                            <span>
                                Nominal asal:
                                <strong class="text-slate-900">
                                    <Money :amount="reversalTarget.amount" />
                                </strong>
                            </span>
                            <span>
                                Arah baru:
                                <strong class="text-slate-900">
                                    {{
                                        reversalTarget.direction === 'masuk'
                                            ? 'Pengeluaran'
                                            : 'Pemasukan'
                                    }}
                                </strong>
                            </span>
                        </div>
                    </div>

                    <FormField
                        id="entry_date"
                        label="Tanggal Transaksi"
                        :error="entryErrors.entry_date"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="entryForm.entry_date"
                                name="entry_date"
                                type="date"
                                required
                                class="min-h-11"
                                :disabled="entryForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <template v-if="!isReversalMode">
                        <FormField
                            id="direction"
                            label="Arah Transaksi"
                            :error="entryErrors.direction"
                            required
                        >
                            <template #default>
                                <div class="grid grid-cols-2 gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-2 rounded-xl"
                                        :class="
                                            entryForm.direction === 'masuk'
                                                ? 'border-[#047857] bg-[#ECFDF5] text-[#047857] hover:bg-[#D1FAE5]'
                                                : 'border-slate-200 bg-white text-slate-700'
                                        "
                                        :disabled="entryForm.processing"
                                        :aria-pressed="
                                            entryForm.direction === 'masuk'
                                        "
                                        @click="setDialogDirection('masuk')"
                                    >
                                        <ArrowDownLeft
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        <span>Pemasukan</span>
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-2 rounded-xl"
                                        :class="
                                            entryForm.direction === 'keluar'
                                                ? 'border-red-600 bg-red-50 text-red-700 hover:bg-red-100'
                                                : 'border-slate-200 bg-white text-slate-700'
                                        "
                                        :disabled="entryForm.processing"
                                        :aria-pressed="
                                            entryForm.direction === 'keluar'
                                        "
                                        @click="setDialogDirection('keluar')"
                                    >
                                        <ArrowUpRight
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        <span>Pengeluaran</span>
                                    </Button>
                                </div>
                            </template>
                        </FormField>

                        <FormField
                            id="dues_type_public_id"
                            label="Pos Kas"
                            :error="entryErrors.dues_type_public_id"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    :model-value="entryForm.dues_type_public_id"
                                    :disabled="entryForm.processing"
                                    @update:model-value="handleDialogPostChange"
                                >
                                    <SelectTrigger
                                        :id="id"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih pos kas"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem :value="UMUM_SENTINEL">
                                            Umum
                                        </SelectItem>
                                        <SelectItem
                                            v-for="post in selectablePosts"
                                            :key="post.public_id ?? post.name"
                                            :value="
                                                post.public_id ?? UMUM_SENTINEL
                                            "
                                        >
                                            {{ post.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <FormField
                            id="category_public_id"
                            label="Kategori"
                            :error="entryErrors.category_public_id"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    :model-value="entryForm.category_public_id"
                                    :disabled="entryForm.processing"
                                    @update:model-value="
                                        handleDialogCategoryChange
                                    "
                                >
                                    <SelectTrigger
                                        :id="id"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih kategori transaksi"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="cat in filteredDialogCategories"
                                            :key="cat.public_id"
                                            :value="cat.public_id"
                                        >
                                            {{ cat.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <FormField
                            id="amount"
                            label="Nominal Transaksi"
                            :error="entryErrors.amount"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <MoneyInput
                                    :id="id"
                                    v-model="entryForm.amount"
                                    name="amount"
                                    :min="1"
                                    required
                                    :disabled="entryForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </template>

                    <FormField
                        id="description"
                        :label="
                            isReversalMode
                                ? 'Alasan Pembalikan / Koreksi'
                                : 'Keterangan Transaksi'
                        "
                        :error="entryErrors.description"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="entryForm.description"
                                name="description"
                                maxlength="500"
                                required
                                :placeholder="
                                    isReversalMode
                                        ? 'Tuliskan alasan koreksi atau pembalikan transaksi...'
                                        : 'Tuliskan rincian transaksi kas...'
                                "
                                :disabled="entryForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        v-if="!isReversalMode"
                        id="receipt"
                        label="Bukti Nota (Opsional)"
                        :error="entryErrors.receipt"
                        hint="Unggah foto nota atau PDF. Disimpan terenkripsi dan hanya dapat dibuka oleh pengurus."
                    >
                        <template #default="{ id }">
                            <FileUpload
                                :id="id"
                                v-model="entryForm.receipt_files"
                                :rules="props.upload_rules"
                                :accept-capture="true"
                                :disabled="entryForm.processing"
                                :error="entryErrors.receipt"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="entryForm.processing"
                            @click="handleEntryDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="entryForm.processing"
                        >
                            <Spinner v-if="entryForm.processing" />
                            <span>
                                {{
                                    isReversalMode
                                        ? 'Simpan Entri Pembalik'
                                        : 'Simpan Transaksi'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
