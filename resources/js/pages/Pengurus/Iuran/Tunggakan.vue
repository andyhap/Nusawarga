<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarClock,
    CheckCircle2,
    Coins,
    RotateCcw,
    Search,
    Users,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { DataTable, FormField, Money, MonthLabel } from '@/components/shared';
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
import { focusFirstError } from '@/lib/form';
import { index as pembayaranIndex } from '@/routes/pengurus/iuran/pembayaran';
import { index as tunggakanIndex } from '@/routes/pengurus/iuran/tunggakan';
import { show as kkShow } from '@/routes/pengurus/kk';
import { update as billingStartUpdate } from '@/routes/pengurus/kk/billing-start';
import type {
    HouseholdArrearsRow,
    PengurusIuranTunggakanProps,
} from '@/types/pages/Keuangan';
import type { DataTableColumn } from '@/types/shared';

const ALL_SENTINEL = 'semua';

const props = defineProps<PengurusIuranTunggakanProps>();

const filterForm = reactive<{
    q: string;
    dues_type: string;
    status: 'semua' | 'menunggak' | 'lunas';
}>({
    q: props.filters.q,
    dues_type:
        props.filters.dues_type !== '' ? props.filters.dues_type : ALL_SENTINEL,
    status: props.filters.status,
});

watch(
    () => props.filters,
    (next) => {
        filterForm.q = next.q;
        filterForm.dues_type =
            next.dues_type !== '' ? next.dues_type : ALL_SENTINEL;
        filterForm.status = next.status;
    },
    { deep: true },
);

const hasActiveFilters = computed(
    () =>
        props.filters.q.trim() !== '' ||
        props.filters.dues_type !== '' ||
        props.filters.status !== 'semua',
);

const hasRowActions = computed(() =>
    props.rows.data.some(
        (row) => row.can.record_payment || row.can.update_billing_start,
    ),
);

const columns = computed<DataTableColumn[]>(() => {
    const base: DataTableColumn[] = [
        {
            key: 'household',
            label: 'Kartu Keluarga',
            class: 'w-[24%] align-top whitespace-normal',
        },
        {
            key: 'billing_start_month',
            label: 'Mulai Tagihan',
            class: 'w-[13%] align-top whitespace-nowrap',
        },
        {
            key: 'by_type',
            label: 'Rincian per Jenis',
            class: 'w-[29%] align-top whitespace-normal',
        },
        {
            key: 'total',
            label: 'Total Tunggakan',
            class: 'w-[16%] align-top whitespace-nowrap',
        },
    ];

    if (hasRowActions.value) {
        base.push({
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            class: 'w-[18%] align-top whitespace-nowrap',
        });
    }

    return base;
});

const emptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Tidak ada data KK yang cocok'
        : 'Belum ada data tunggakan KK',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Ubah kata kunci pencarian, jenis iuran, atau status tunggakan untuk melihat KK lainnya.'
        : 'Data tunggakan KK aktif akan tampil di sini setelah KK dan jenis iuran tersedia.',
);

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.dues_type !== '' && filterForm.dues_type !== ALL_SENTINEL) {
        query.dues_type = filterForm.dues_type;
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(tunggakanIndex().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function handleDuesTypeChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    filterForm.dues_type = value;
    applyFilters();
}

function handleStatusChange(value: unknown): void {
    if (value === 'semua' || value === 'menunggak' || value === 'lunas') {
        filterForm.status = value;
        applyFilters();
    }
}

function resetFilters(): void {
    filterForm.q = '';
    filterForm.dues_type = ALL_SENTINEL;
    filterForm.status = 'semua';

    router.get(
        tunggakanIndex().url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

const billingStartTarget = ref<HouseholdArrearsRow | null>(null);

const billingStartForm = useForm({
    billing_start_month: '',
});

function openBillingStartDialog(row: HouseholdArrearsRow): void {
    if (!row.can.update_billing_start || billingStartForm.processing) {
        return;
    }

    billingStartForm.clearErrors();
    billingStartForm.billing_start_month = row.billing_start_month;
    billingStartTarget.value = row;
}

function handleBillingStartDialogOpenChange(nextOpen: boolean): void {
    if (billingStartForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        billingStartTarget.value = null;
        billingStartForm.clearErrors();
    }
}

function submitBillingStart(): void {
    if (!billingStartTarget.value || billingStartForm.processing) {
        return;
    }

    billingStartForm.put(
        billingStartUpdate({
            household: billingStartTarget.value.household_public_id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                billingStartTarget.value = null;
            },
            onError: () => {
                void nextTick(() =>
                    focusFirstError(
                        billingStartForm.errors as Record<
                            string,
                            string | undefined
                        >,
                    ),
                );
            },
        },
    );
}
</script>

<template>
    <Head title="Rekap Tunggakan Iuran" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Rekap Tunggakan Iuran
            </h1>
            <p class="text-sm text-slate-600">
                Pantau tunggakan iuran setiap KK aktif per jenis iuran dan atur
                bulan mulai tagihan KK bila diperlukan.
            </p>
        </header>

        <section
            aria-label="Ringkasan tunggakan iuran"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
        >
            <div
                class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800"
                    aria-hidden="true"
                >
                    <Coins class="size-5" />
                </div>
                <div class="min-w-0 space-y-0.5">
                    <p class="text-xs font-medium text-slate-600">
                        Total Tunggakan
                    </p>
                    <p class="text-lg font-bold text-slate-900">
                        <Money :amount="props.summary.total_arrears_amount" />
                    </p>
                    <p class="text-xs text-slate-600">
                        {{ props.summary.total_arrears_months }} tagihan belum
                        lunas
                    </p>
                </div>
            </div>

            <div
                class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800"
                    aria-hidden="true"
                >
                    <AlertCircle class="size-5" />
                </div>
                <div class="min-w-0 space-y-0.5">
                    <p class="text-xs font-medium text-slate-600">
                        KK Menunggak
                    </p>
                    <p class="text-lg font-bold text-slate-900 tabular-nums">
                        {{ props.summary.households_with_arrears }} /
                        {{ props.summary.total_households }} KK
                    </p>
                    <p class="text-xs text-slate-600">
                        KK aktif dengan tunggakan
                    </p>
                </div>
            </div>

            <div
                class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                    aria-hidden="true"
                >
                    <CheckCircle2 class="size-5" />
                </div>
                <div class="min-w-0 space-y-0.5">
                    <p class="text-xs font-medium text-slate-600">KK Lunas</p>
                    <p class="text-lg font-bold text-[#047857] tabular-nums">
                        {{ props.summary.households_up_to_date }}
                    </p>
                    <p class="text-xs text-slate-600">Tidak ada tunggakan</p>
                </div>
            </div>

            <div
                class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"
                    aria-hidden="true"
                >
                    <CalendarClock class="size-5" />
                </div>
                <div class="min-w-0 space-y-0.5">
                    <p class="text-xs font-medium text-slate-600">
                        Posisi Hingga
                    </p>
                    <p class="text-lg font-bold text-slate-900">
                        <MonthLabel :value="props.summary.as_of_month" />
                    </p>
                    <p class="text-xs text-slate-600">
                        Perhitungan bulan berjalan
                    </p>
                </div>
            </div>
        </section>

        <DataTable
            :items="props.rows"
            :columns="columns"
            row-key="household_public_id"
            :empty-title="emptyTitle"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <form
                    class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4"
                    @submit.prevent="applyFilters"
                >
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label
                            for="tunggakan-search"
                            class="text-xs font-medium text-slate-700"
                        >
                            Cari KK atau Alamat
                        </Label>
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="tunggakan-search"
                                    v-model="filterForm.q"
                                    type="search"
                                    class="pl-9"
                                    placeholder="Nama kepala keluarga atau alamat..."
                                />
                            </div>
                            <Button
                                type="submit"
                                variant="secondary"
                                class="min-h-11 shrink-0 rounded-xl"
                            >
                                Cari
                            </Button>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label
                            for="tunggakan-dues-type"
                            class="text-xs font-medium text-slate-700"
                        >
                            Jenis Iuran
                        </Label>
                        <Select
                            :model-value="filterForm.dues_type"
                            @update:model-value="handleDuesTypeChange"
                        >
                            <SelectTrigger
                                id="tunggakan-dues-type"
                                class="min-h-11 w-full"
                            >
                                <SelectValue placeholder="Semua Jenis Iuran" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="ALL_SENTINEL">
                                    Semua Jenis Iuran
                                </SelectItem>
                                <SelectItem
                                    v-for="dt in props.dues_types"
                                    :key="dt.public_id"
                                    :value="dt.public_id"
                                >
                                    {{ dt.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-1.5">
                        <Label
                            for="tunggakan-status"
                            class="text-xs font-medium text-slate-700"
                        >
                            Status Tunggakan
                        </Label>
                        <div class="flex gap-2">
                            <Select
                                :model-value="filterForm.status"
                                @update:model-value="handleStatusChange"
                            >
                                <SelectTrigger
                                    id="tunggakan-status"
                                    class="min-h-11 w-full"
                                >
                                    <SelectValue placeholder="Semua Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">
                                        Semua Status
                                    </SelectItem>
                                    <SelectItem value="menunggak">
                                        Menunggak
                                    </SelectItem>
                                    <SelectItem value="lunas">
                                        Lunas
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <Button
                                v-if="hasActiveFilters"
                                type="button"
                                variant="outline"
                                class="min-h-11 shrink-0 rounded-xl border-slate-200 px-3"
                                aria-label="Atur ulang filter tunggakan"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                            </Button>
                        </div>
                    </div>
                </form>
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
                    <span>Tampilkan Semua KK</span>
                </Button>
            </template>

            <template #cell-household="{ row }">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <Link
                            v-if="row.can.view_household"
                            :href="kkShow(row.household_public_id).url"
                            class="inline-flex min-h-11 items-center font-semibold text-[#047857] underline-offset-4 hover:underline"
                        >
                            {{ row.head_name }}
                        </Link>
                        <span v-else class="font-semibold text-slate-900">
                            {{ row.head_name }}
                        </span>
                        <span
                            v-if="row.has_self_recorded_payment"
                            class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                        >
                            Pembayaran KK Sendiri
                        </span>
                    </div>
                    <p class="text-xs text-slate-600">
                        {{ row.address }}
                    </p>
                </div>
            </template>

            <template #cell-billing_start_month="{ row }">
                <MonthLabel
                    :value="row.billing_start_month"
                    class="text-sm text-slate-900"
                />
            </template>

            <template #cell-by_type="{ row }">
                <p
                    v-if="row.by_type.length === 0"
                    class="text-xs text-slate-500"
                >
                    Belum ada jenis iuran aktif
                </p>
                <ul v-else class="space-y-1.5 text-xs">
                    <li
                        v-for="item in row.by_type"
                        :key="item.dues_type_public_id"
                        class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-1.5"
                    >
                        <span class="min-w-0 font-medium text-slate-900">
                            {{ item.dues_type_name }}
                        </span>
                        <span class="shrink-0 text-slate-700">
                            <template v-if="item.unpaid_count > 0">
                                {{ item.unpaid_count }} bln -
                                <Money
                                    :amount="item.arrears_amount"
                                    class="font-semibold text-slate-900"
                                />
                            </template>
                            <span v-else class="font-medium text-[#047857]">
                                Lunas
                            </span>
                        </span>
                    </li>
                </ul>
            </template>

            <template #cell-total="{ row }">
                <div class="space-y-1">
                    <p
                        class="text-sm font-bold"
                        :class="
                            row.total_arrears_months > 0
                                ? 'text-slate-900'
                                : 'text-[#047857]'
                        "
                    >
                        <Money :amount="row.total_arrears_amount" />
                    </p>
                    <p class="text-xs text-slate-600">
                        <template v-if="row.total_arrears_months > 0">
                            {{ row.total_arrears_months }} tagihan belum lunas
                        </template>
                        <template v-else>Lunas</template>
                    </p>
                </div>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex flex-col items-end gap-2">
                    <Button
                        v-if="row.can.record_payment"
                        as-child
                        class="min-h-11 rounded-xl bg-[#047857] px-3 text-white hover:bg-[#065F46]"
                    >
                        <Link
                            :href="
                                pembayaranIndex({
                                    query: {
                                        household: row.household_public_id,
                                    },
                                }).url
                            "
                        >
                            Catat Bayar
                        </Link>
                    </Button>

                    <Button
                        v-if="row.can.update_billing_start"
                        type="button"
                        variant="outline"
                        class="min-h-11 rounded-xl border-slate-200 px-3"
                        @click="openBillingStartDialog(row)"
                    >
                        Atur Mulai Tagihan
                    </Button>
                </div>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Link
                                    v-if="row.can.view_household"
                                    :href="kkShow(row.household_public_id).url"
                                    class="inline-flex min-h-11 items-center text-sm font-semibold text-[#047857] underline-offset-4 hover:underline"
                                >
                                    {{ row.head_name }}
                                </Link>
                                <span
                                    v-else
                                    class="text-sm font-semibold break-words text-slate-900"
                                >
                                    {{ row.head_name }}
                                </span>
                                <span
                                    v-if="row.has_self_recorded_payment"
                                    class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                                >
                                    Pembayaran KK Sendiri
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">
                                {{ row.address }}
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                row.total_arrears_months > 0
                                    ? 'border-amber-200 bg-amber-100 text-amber-800'
                                    : 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                            "
                        >
                            {{
                                row.total_arrears_months > 0
                                    ? `${row.total_arrears_months} tagihan`
                                    : 'Lunas'
                            }}
                        </span>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                    >
                        <div>
                            <p class="text-slate-500">Mulai Tagihan</p>
                            <p class="mt-0.5 font-medium text-slate-900">
                                <MonthLabel :value="row.billing_start_month" />
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-500">Total Tunggakan</p>
                            <p
                                class="mt-0.5 font-bold"
                                :class="
                                    row.total_arrears_months > 0
                                        ? 'text-slate-900'
                                        : 'text-[#047857]'
                                "
                            >
                                <Money :amount="row.total_arrears_amount" />
                            </p>
                        </div>
                    </div>

                    <ul
                        v-if="row.by_type.length > 0"
                        class="space-y-1.5 text-xs"
                    >
                        <li
                            v-for="item in row.by_type"
                            :key="item.dues_type_public_id"
                            class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-white px-3 py-2"
                        >
                            <span class="min-w-0 font-medium text-slate-900">
                                {{ item.dues_type_name }}
                            </span>
                            <span class="shrink-0 text-slate-700">
                                <template v-if="item.unpaid_count > 0">
                                    {{ item.unpaid_count }} bln -
                                    <Money
                                        :amount="item.arrears_amount"
                                        class="font-semibold text-slate-900"
                                    />
                                </template>
                                <span v-else class="font-medium text-[#047857]">
                                    Lunas
                                </span>
                            </span>
                        </li>
                    </ul>

                    <div
                        v-if="
                            row.can.record_payment ||
                            row.can.update_billing_start
                        "
                        class="flex flex-col gap-2 pt-1"
                    >
                        <Button
                            v-if="row.can.record_payment"
                            as-child
                            class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                        >
                            <Link
                                :href="
                                    pembayaranIndex({
                                        query: {
                                            household: row.household_public_id,
                                        },
                                    }).url
                                "
                            >
                                Catat Bayar
                            </Link>
                        </Button>

                        <Button
                            v-if="row.can.update_billing_start"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full rounded-xl border-slate-200"
                            @click="openBillingStartDialog(row)"
                        >
                            Atur Mulai Tagihan
                        </Button>
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog
            :open="billingStartTarget !== null"
            @update:open="handleBillingStartDialogOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form
                    v-if="billingStartTarget"
                    class="grid gap-4"
                    @submit.prevent="submitBillingStart"
                >
                    <DialogHeader>
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                                aria-hidden="true"
                            >
                                <Users class="size-5" />
                            </div>
                            <div class="min-w-0 flex-1 text-left">
                                <DialogTitle class="text-slate-900">
                                    Atur Bulan Mulai Tagihan
                                </DialogTitle>
                                <DialogDescription class="mt-1 text-slate-600">
                                    {{ billingStartTarget.head_name }} -
                                    {{ billingStartTarget.address }}
                                </DialogDescription>
                            </div>
                        </div>
                    </DialogHeader>

                    <FormField
                        id="tunggakan-billing-start-month"
                        label="Bulan Mulai Tagihan"
                        :error="billingStartForm.errors.billing_start_month"
                        required
                        hint="Bulan sebelum bulan mulai tagihan ditandai Tidak Ditagih. Anda dapat memundurkan bulan untuk memasukkan tunggakan lama."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="billingStartForm.billing_start_month"
                                name="billing_start_month"
                                type="month"
                                required
                                :disabled="billingStartForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="billingStartForm.processing"
                            @click="handleBillingStartDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="billingStartForm.processing"
                        >
                            <Spinner v-if="billingStartForm.processing" />
                            <span>Simpan Perubahan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
