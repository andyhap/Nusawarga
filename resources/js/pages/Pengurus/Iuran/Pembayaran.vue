<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    Banknote,
    Check,
    CreditCard,
    Info,
    RotateCcw,
    Search,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    FormField,
    Money,
    MonthLabel,
    StatusBadge,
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
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { formatMonthLabel, formatRupiah } from '@/lib/format';
import {
    index as pembayaranIndex,
    store as pembayaranStore,
    voidMethod as pembayaranVoid,
} from '@/routes/pengurus/iuran/pembayaran';
import type {
    DuesPaymentKind,
    DuesPaymentMethod,
    DuesPaymentRow,
    DuesPaymentStatus,
    PaymentMonthCell,
    PengurusIuranPembayaranProps,
} from '@/types/pages/Keuangan';
import type { DataTableColumn } from '@/types/shared';

const ALL_SENTINEL = 'semua';

const props = defineProps<PengurusIuranPembayaranProps>();

const householdSearch = ref('');
const recordHouseholdId = ref(
    props.filters.household !== '' ? props.filters.household : ALL_SENTINEL,
);
const recordDuesTypeId = ref(
    props.filters.dues_type !== '' ? props.filters.dues_type : ALL_SENTINEL,
);
const selectedMonths = ref<string[]>([]);
const isLoadingGrid = ref(false);
const recordConfirmOpen = ref(false);

const filterForm = reactive<{
    household: string;
    dues_type: string;
    month: string;
    status: 'semua' | DuesPaymentStatus;
}>({
    household:
        props.filters.household !== '' ? props.filters.household : ALL_SENTINEL,
    dues_type:
        props.filters.dues_type !== '' ? props.filters.dues_type : ALL_SENTINEL,
    month: props.filters.month,
    status: props.filters.status,
});

const recordForm = useForm<{
    household_public_id: string;
    paid_on: string;
    method: DuesPaymentMethod;
    kind: DuesPaymentKind;
    note: string;
    items: { dues_type_public_id: string; period_month: string }[];
}>({
    household_public_id: '',
    paid_on: props.today,
    method: 'tunai',
    kind: 'bayar',
    note: '',
    items: [],
});

watch(
    () => props.filters,
    (next) => {
        const nextHousehold =
            next.household !== '' ? next.household : ALL_SENTINEL;
        const nextDuesType =
            next.dues_type !== '' ? next.dues_type : ALL_SENTINEL;

        recordHouseholdId.value = nextHousehold;
        recordDuesTypeId.value = nextDuesType;
        filterForm.household = nextHousehold;
        filterForm.dues_type = nextDuesType;
        filterForm.month = next.month;
        filterForm.status = next.status;
    },
    { deep: true },
);

watch(
    () => props.month_grid,
    () => {
        selectedMonths.value = [];
    },
);

const selectedRecordHousehold = computed(
    () =>
        props.households.find((h) => h.public_id === recordHouseholdId.value) ??
        null,
);

const selectedRecordDuesType = computed(
    () =>
        props.dues_types.find((t) => t.public_id === recordDuesTypeId.value) ??
        null,
);

const filteredRecordHouseholds = computed(() => {
    const needle = householdSearch.value.trim().toLowerCase();

    if (needle === '') {
        return props.households;
    }

    return props.households.filter(
        (h) =>
            h.head_name.toLowerCase().includes(needle) ||
            h.address.toLowerCase().includes(needle),
    );
});

const displayedRecordHouseholds = computed(() => {
    const selected = selectedRecordHousehold.value;
    const matches = filteredRecordHouseholds.value;

    if (
        selected !== null &&
        !matches.some((h) => h.public_id === selected.public_id)
    ) {
        return [selected, ...matches];
    }

    return matches;
});

const selectableCellMap = computed(() => {
    const map = new Map<string, PaymentMonthCell>();

    for (const cell of props.month_grid) {
        if (cell.selectable) {
            map.set(cell.period_month, cell);
        }
    }

    return map;
});

const hasGridSelectionReady = computed(
    () =>
        recordHouseholdId.value !== ALL_SENTINEL &&
        recordDuesTypeId.value !== ALL_SENTINEL,
);

const selectedMonthsSet = computed(() => new Set(selectedMonths.value));

const selectedTotalAmount = computed(() => {
    if (recordForm.kind === 'keringanan') {
        return 0;
    }

    return selectedMonths.value.reduce((sum, periodMonth) => {
        const cell = selectableCellMap.value.get(periodMonth);

        return sum + (cell?.rate_amount ?? 0);
    }, 0);
});

const recordErrors = computed(
    () => recordForm.errors as Record<string, string | undefined>,
);

const recordConfirmDescription = computed(() => {
    const kkLabel = selectedRecordHousehold.value?.head_name ?? 'KK terpilih';
    const typeLabel =
        selectedRecordDuesType.value?.name ?? 'Jenis iuran terpilih';
    const totalLabel = formatRupiah(selectedTotalAmount.value);
    const count = selectedMonths.value.length;

    if (recordForm.kind === 'keringanan') {
        return `Catat keringanan ${typeLabel} sebanyak ${count} bulan untuk KK ${kkLabel} (nominal Rp 0, tanpa entri kas) pada tanggal ${recordForm.paid_on}?`;
    }

    const methodLabel = recordForm.method === 'transfer' ? 'Transfer' : 'Tunai';

    return `Catat pembayaran ${typeLabel} sebanyak ${count} bulan untuk KK ${kkLabel} sebesar ${totalLabel} (${methodLabel}) pada tanggal ${recordForm.paid_on}? Penerimaan akan masuk otomatis ke Buku Kas.`;
});

function buildQuery(params: {
    household: string;
    dues_type: string;
    month: string;
    status: string;
}): Record<string, string> {
    const query: Record<string, string> = {};

    if (params.household !== '' && params.household !== ALL_SENTINEL) {
        query.household = params.household;
    }

    if (params.dues_type !== '' && params.dues_type !== ALL_SENTINEL) {
        query.dues_type = params.dues_type;
    }

    if (params.month.trim() !== '') {
        query.month = params.month.trim();
    }

    if (params.status !== '' && params.status !== ALL_SENTINEL) {
        query.status = params.status;
    }

    return query;
}

function navigateWithParams(
    params: {
        household: string;
        dues_type: string;
        month: string;
        status: string;
    },
    trackGridLoading = false,
): void {
    router.get(pembayaranIndex().url, buildQuery(params), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            if (trackGridLoading) {
                isLoadingGrid.value = true;
            }
        },
        onFinish: () => {
            if (trackGridLoading) {
                isLoadingGrid.value = false;
            }
        },
    });
}

function handleRecordHouseholdChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    recordHouseholdId.value = value;
    selectedMonths.value = [];
    recordForm.clearErrors('household_public_id', 'items');

    navigateWithParams(
        {
            household: value,
            dues_type: recordDuesTypeId.value,
            month: filterForm.month,
            status: filterForm.status,
        },
        true,
    );
}

function handleRecordDuesTypeChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    recordDuesTypeId.value = value;
    selectedMonths.value = [];
    recordForm.clearErrors('items');

    navigateWithParams(
        {
            household: recordHouseholdId.value,
            dues_type: value,
            month: filterForm.month,
            status: filterForm.status,
        },
        true,
    );
}

function toggleMonth(cell: PaymentMonthCell): void {
    if (!cell.selectable || recordForm.processing) {
        return;
    }

    recordForm.clearErrors('items');

    if (selectedMonthsSet.value.has(cell.period_month)) {
        selectedMonths.value = selectedMonths.value.filter(
            (m) => m !== cell.period_month,
        );

        return;
    }

    selectedMonths.value = [...selectedMonths.value, cell.period_month];
}

function setRecordKind(kind: DuesPaymentKind): void {
    if (recordForm.processing) {
        return;
    }

    recordForm.kind = kind;
    recordForm.clearErrors('kind', 'note', 'method');
}

function setRecordMethod(method: DuesPaymentMethod): void {
    if (recordForm.processing) {
        return;
    }

    recordForm.method = method;
    recordForm.clearErrors('method');
}

function openRecordConfirm(): void {
    if (recordForm.processing) {
        return;
    }

    recordForm.clearErrors();

    if (recordHouseholdId.value === ALL_SENTINEL) {
        recordForm.setError(
            'household_public_id',
            'KK wajib dipilih terlebih dahulu.',
        );
        void nextTick(() => focusFirstError(recordErrors.value));

        return;
    }

    if (selectedMonths.value.length === 0) {
        recordForm.setError('items', 'Pilih minimal satu bulan iuran.');
        void nextTick(() => focusFirstError(recordErrors.value));

        return;
    }

    if (recordForm.kind === 'keringanan' && recordForm.note.trim() === '') {
        recordForm.setError(
            'note',
            'Keterangan wajib diisi untuk pencatatan keringanan.',
        );
        void nextTick(() => focusFirstError(recordErrors.value));

        return;
    }

    recordConfirmOpen.value = true;
}

function submitRecordPayment(): void {
    if (
        recordForm.processing ||
        recordHouseholdId.value === ALL_SENTINEL ||
        recordDuesTypeId.value === ALL_SENTINEL ||
        selectedMonths.value.length === 0
    ) {
        return;
    }

    recordForm
        .transform((data) => ({
            household_public_id: recordHouseholdId.value,
            paid_on: data.paid_on,
            method: data.kind === 'keringanan' ? 'tunai' : data.method,
            kind: data.kind,
            note: data.note.trim() === '' ? null : data.note.trim(),
            items: [...selectedMonths.value].sort().map((periodMonth) => ({
                dues_type_public_id: recordDuesTypeId.value,
                period_month: periodMonth,
            })),
        }))
        .post(pembayaranStore().url, {
            preserveScroll: true,
            onSuccess: () => {
                recordConfirmOpen.value = false;
                selectedMonths.value = [];
                recordForm.kind = 'bayar';
                recordForm.method = 'tunai';
                recordForm.paid_on = props.today;
                recordForm.note = '';
            },
            onError: () => {
                recordConfirmOpen.value = false;
                void nextTick(() => focusFirstError(recordErrors.value));
            },
        });
}

function applyHistoryFilters(): void {
    navigateWithParams({
        household: filterForm.household,
        dues_type: filterForm.dues_type,
        month: filterForm.month,
        status: filterForm.status,
    });
}

function handleFilterHouseholdChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    filterForm.household = value;
    applyHistoryFilters();
}

function handleFilterDuesTypeChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    filterForm.dues_type = value;
    applyHistoryFilters();
}

function handleFilterStatusChange(value: unknown): void {
    if (value === 'semua' || value === 'aktif' || value === 'dibatalkan') {
        filterForm.status = value;
        applyHistoryFilters();
    }
}

function resetHistoryFilters(): void {
    filterForm.household = ALL_SENTINEL;
    filterForm.dues_type = ALL_SENTINEL;
    filterForm.month = '';
    filterForm.status = 'semua';

    navigateWithParams({
        household: ALL_SENTINEL,
        dues_type: ALL_SENTINEL,
        month: '',
        status: 'semua',
    });
}

const hasActiveHistoryFilters = computed(
    () =>
        props.filters.household !== '' ||
        props.filters.dues_type !== '' ||
        props.filters.month !== '' ||
        props.filters.status !== 'semua',
);

const hasVoidableRows = computed(() =>
    props.payments.data.some((row) => row.can.void),
);

const tableColumns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        {
            key: 'household',
            label: 'Kartu Keluarga',
            class: 'w-[24%] align-top whitespace-normal',
        },
        {
            key: 'dues',
            label: 'Iuran & Bulan',
            class: 'w-[18%] align-top whitespace-normal',
        },
        {
            key: 'payment',
            label: 'Nominal & Tanggal',
            class: 'w-[20%] align-top whitespace-normal',
        },
        {
            key: 'status',
            label: 'Status & Pencatat',
            class: 'w-[26%] align-top whitespace-normal',
        },
    ];

    if (hasVoidableRows.value) {
        cols.push({
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            class: 'w-[12%] align-top whitespace-nowrap',
        });
    }

    return cols;
});

const emptyHistoryTitle = computed(() =>
    hasActiveHistoryFilters.value
        ? 'Tidak ada pembayaran yang cocok'
        : 'Belum ada riwayat pembayaran iuran',
);

const emptyHistoryDescription = computed(() =>
    hasActiveHistoryFilters.value
        ? 'Ubah atau atur ulang filter KK, jenis iuran, bulan, atau status untuk melihat catatan lainnya.'
        : 'Catatan pembayaran iuran dan keringanan warga akan tampil di sini setelah dicatat oleh Bendahara.',
);

const voidTarget = ref<DuesPaymentRow | null>(null);

const voidForm = useForm<{
    void_reason: string;
    use_replacement: boolean;
    replacement_paid_on: string;
    replacement_kind: DuesPaymentKind;
    replacement_method: DuesPaymentMethod;
    replacement_dues_type_public_id: string;
    replacement_period_month: string;
    replacement_note: string;
}>({
    void_reason: '',
    use_replacement: false,
    replacement_paid_on: props.today,
    replacement_kind: 'bayar',
    replacement_method: 'tunai',
    replacement_dues_type_public_id: '',
    replacement_period_month: props.current_month,
    replacement_note: '',
});

const voidErrors = computed(
    () => voidForm.errors as Record<string, string | undefined>,
);

const voidGeneralError = computed(
    () =>
        voidErrors.value.status ??
        voidErrors.value.items ??
        voidErrors.value.household_public_id ??
        null,
);

function openVoidDialog(row: DuesPaymentRow): void {
    if (!row.can.void || voidForm.processing) {
        return;
    }

    voidForm.clearErrors();
    voidForm.void_reason = '';
    voidForm.use_replacement = false;
    voidForm.replacement_paid_on = props.today;
    voidForm.replacement_kind = row.kind;
    voidForm.replacement_method = row.method;
    voidForm.replacement_dues_type_public_id = row.dues_type_public_id;
    voidForm.replacement_period_month = row.period_month;
    voidForm.replacement_note = '';
    voidTarget.value = row;
}

function handleVoidDialogOpenChange(nextOpen: boolean): void {
    if (voidForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        voidTarget.value = null;
        voidForm.clearErrors();
    }
}

function submitVoidPayment(): void {
    if (!voidTarget.value || voidForm.processing) {
        return;
    }

    voidForm.clearErrors();

    if (voidForm.void_reason.trim() === '') {
        voidForm.setError('void_reason', 'Alasan pembatalan wajib diisi.');
        void nextTick(() => focusFirstError(voidErrors.value));

        return;
    }

    if (
        voidForm.use_replacement &&
        voidForm.replacement_kind === 'keringanan' &&
        voidForm.replacement_note.trim() === ''
    ) {
        voidForm.setError(
            'replacement.note' as never,
            'Keterangan wajib diisi untuk pengganti berjenis keringanan.',
        );
        void nextTick(() => focusFirstError(voidErrors.value));

        return;
    }

    voidForm
        .transform((data) => ({
            void_reason: data.void_reason.trim(),
            replacement: data.use_replacement
                ? {
                      paid_on: data.replacement_paid_on,
                      kind: data.replacement_kind,
                      method:
                          data.replacement_kind === 'keringanan'
                              ? 'tunai'
                              : data.replacement_method,
                      dues_type_public_id: data.replacement_dues_type_public_id,
                      period_month: data.replacement_period_month,
                      note:
                          data.replacement_note.trim() === ''
                              ? null
                              : data.replacement_note.trim(),
                  }
                : null,
        }))
        .post(pembayaranVoid({ duesPayment: voidTarget.value.public_id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                voidTarget.value = null;
                voidForm.reset();
            },
            onError: () => {
                void nextTick(() => focusFirstError(voidErrors.value));
            },
        });
}
</script>

<template>
    <Head title="Pembayaran Iuran" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Pembayaran Iuran
                </h1>
                <p class="text-sm text-slate-600">
                    Catat pembayaran iuran bulanan atau keringanan warga dan
                    pantau riwayat transaksi. Bulan berjalan:
                    <MonthLabel
                        :value="props.current_month"
                        class="font-medium text-slate-900"
                    />.
                </p>
            </div>
            <p
                v-if="!props.can.record"
                class="inline-flex w-fit items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-700"
            >
                Mode lihat riwayat
            </p>
        </header>

        <section
            v-if="props.can.record"
            aria-labelledby="record-payment-heading"
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div class="border-b border-slate-100 pb-4">
                <h2
                    id="record-payment-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Catat Pembayaran atau Keringanan Cepat
                </h2>
                <p class="mt-0.5 text-xs text-slate-600">
                    Pilih KK aktif dan jenis iuran untuk memuat bulan yang dapat
                    dicatat beserta tarif resminya.
                </p>
            </div>

            <Alert
                v-if="recordErrors.paid_on"
                variant="destructive"
                role="alert"
                class="rounded-xl border-red-200 bg-red-50 text-red-900"
            >
                <AlertCircle class="size-4" aria-hidden="true" />
                <AlertTitle>Tanggal Pencatatan Ditolak</AlertTitle>
                <AlertDescription>{{ recordErrors.paid_on }}</AlertDescription>
            </Alert>

            <Alert
                v-if="recordErrors.household_public_id || recordErrors.items"
                variant="destructive"
                role="alert"
                class="rounded-xl border-red-200 bg-red-50 text-red-900"
            >
                <AlertCircle class="size-4" aria-hidden="true" />
                <AlertDescription>
                    {{ recordErrors.household_public_id ?? recordErrors.items }}
                </AlertDescription>
            </Alert>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="space-y-3 rounded-xl border border-slate-200 p-4">
                    <FormField
                        id="record-household-search"
                        label="Filter Ketik Cepat KK"
                        hint="Cari nama kepala keluarga atau alamat untuk menyaring pilihan KK di bawah."
                    >
                        <template #default="{ id, describedBy }">
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    :id="id"
                                    v-model="householdSearch"
                                    type="search"
                                    class="pl-9"
                                    placeholder="Ketik nama kepala keluarga atau alamat..."
                                    :aria-describedby="describedBy"
                                />
                            </div>
                        </template>
                    </FormField>

                    <FormField
                        id="record-household-select"
                        label="Pilih KK Aktif"
                        :error="recordErrors.household_public_id"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                :model-value="recordHouseholdId"
                                @update:model-value="
                                    handleRecordHouseholdChange
                                "
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue placeholder="Pilih KK aktif" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="ALL_SENTINEL">
                                        Pilih KK aktif
                                    </SelectItem>
                                    <SelectItem
                                        v-for="h in displayedRecordHouseholds"
                                        :key="h.public_id"
                                        :value="h.public_id"
                                    >
                                        {{ h.head_name }} - {{ h.address }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <p
                        v-if="householdSearch.trim() !== ''"
                        class="text-xs text-slate-600"
                    >
                        Menampilkan {{ filteredRecordHouseholds.length }} dari
                        {{ props.households.length }} KK aktif.
                    </p>

                    <p
                        v-if="selectedRecordHousehold"
                        class="text-xs text-slate-600"
                    >
                        Mulai tagihan:
                        <MonthLabel
                            :value="selectedRecordHousehold.billing_start_month"
                            class="font-medium text-slate-900"
                        />
                        ({{ selectedRecordHousehold.address }})
                    </p>
                </div>

                <div class="space-y-3 rounded-xl border border-slate-200 p-4">
                    <FormField
                        id="record-dues-type-select"
                        label="Pilih Jenis Iuran"
                        required
                    >
                        <template #default="{ id, describedBy }">
                            <Select
                                :model-value="recordDuesTypeId"
                                @update:model-value="handleRecordDuesTypeChange"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full"
                                    :aria-describedby="describedBy"
                                >
                                    <SelectValue
                                        placeholder="Pilih jenis iuran"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="ALL_SENTINEL">
                                        Pilih jenis iuran
                                    </SelectItem>
                                    <SelectItem
                                        v-for="dt in props.dues_types"
                                        :key="dt.public_id"
                                        :value="dt.public_id"
                                    >
                                        {{
                                            dt.is_active
                                                ? dt.name
                                                : `${dt.name} (Nonaktif)`
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <p class="text-xs leading-relaxed text-slate-600">
                        Kisi bulan otomatis memuat periode dari bulan mulai
                        tagihan KK hingga 6 bulan bayar di muka.
                    </p>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">
                        Pilih Bulan Tagihan
                    </h3>
                    <span
                        v-if="isLoadingGrid"
                        class="inline-flex items-center gap-1.5 text-xs font-medium text-[#047857]"
                    >
                        <Spinner class="size-3.5" />
                        <span>Memuat kisi bulan...</span>
                    </span>
                </div>

                <div
                    v-if="!hasGridSelectionReady"
                    class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600"
                >
                    Pilih KK aktif dan jenis iuran di atas untuk menampilkan
                    kisi bulan yang dapat dicatat.
                </div>

                <div
                    v-else-if="props.month_grid.length === 0"
                    class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600"
                >
                    Tidak ada periode bulan yang tersedia untuk kombinasi KK dan
                    jenis iuran ini.
                </div>

                <div v-else class="space-y-2">
                    <div
                        class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4"
                    >
                        <button
                            v-for="cell in props.month_grid"
                            :key="cell.period_month"
                            type="button"
                            :disabled="
                                !cell.selectable || recordForm.processing
                            "
                            :aria-pressed="
                                cell.selectable
                                    ? selectedMonthsSet.has(cell.period_month)
                                    : undefined
                            "
                            class="flex min-h-11 flex-col justify-between gap-2 rounded-xl border p-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            :class="[
                                !cell.selectable
                                    ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-500 opacity-85'
                                    : selectedMonthsSet.has(cell.period_month)
                                      ? 'cursor-pointer border-[#047857] bg-[#ECFDF5] text-[#065F46] ring-2 ring-[#047857]/25'
                                      : 'cursor-pointer border-slate-200 bg-white text-slate-900 hover:border-[#047857]/60 hover:bg-emerald-50/30',
                            ]"
                            @click="toggleMonth(cell)"
                        >
                            <div
                                class="flex w-full items-start justify-between gap-2"
                            >
                                <MonthLabel
                                    :value="cell.period_month"
                                    class="text-sm font-semibold text-slate-900"
                                />
                                <span
                                    v-if="
                                        cell.selectable &&
                                        selectedMonthsSet.has(cell.period_month)
                                    "
                                    class="flex size-5 shrink-0 items-center justify-center rounded-full bg-[#047857] text-white"
                                    aria-hidden="true"
                                >
                                    <Check class="size-3.5" />
                                </span>
                                <StatusBadge
                                    v-else-if="cell.status !== 'belum'"
                                    module="pembayaran"
                                    status="aktif"
                                    :sub-type="
                                        cell.status === 'keringanan'
                                            ? 'keringanan'
                                            : 'bayar'
                                    "
                                />
                            </div>

                            <div class="text-xs font-medium">
                                <Money
                                    v-if="cell.rate_amount !== null"
                                    :amount="cell.rate_amount"
                                    :class="
                                        selectedMonthsSet.has(cell.period_month)
                                            ? 'text-[#065F46]'
                                            : 'text-slate-700'
                                    "
                                />
                                <span v-else class="text-slate-500">
                                    Tarif belum ditetapkan
                                </span>
                            </div>
                        </button>
                    </div>
                    <InputError :message="recordErrors.items" />
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 lg:grid-cols-2"
            >
                <div class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-sm font-medium text-slate-900">
                            Mode Pencatatan
                            <span class="text-red-600" aria-hidden="true">
                                *
                            </span>
                        </Label>
                        <div
                            role="radiogroup"
                            aria-label="Mode pencatatan"
                            class="grid grid-cols-1 gap-2.5 sm:grid-cols-2"
                        >
                            <button
                                type="button"
                                role="radio"
                                :aria-checked="recordForm.kind === 'bayar'"
                                :disabled="recordForm.processing"
                                class="flex min-h-11 cursor-pointer flex-col items-start gap-0.5 rounded-xl border p-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                :class="
                                    recordForm.kind === 'bayar'
                                        ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                "
                                @click="setRecordKind('bayar')"
                            >
                                <span class="text-sm font-semibold">
                                    Pembayaran Normal
                                </span>
                                <span class="text-xs text-slate-600">
                                    Sesuai tarif, masuk ke Buku Kas
                                </span>
                            </button>

                            <button
                                type="button"
                                role="radio"
                                :aria-checked="recordForm.kind === 'keringanan'"
                                :disabled="recordForm.processing"
                                class="flex min-h-11 cursor-pointer flex-col items-start gap-0.5 rounded-xl border p-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                :class="
                                    recordForm.kind === 'keringanan'
                                        ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                "
                                @click="setRecordKind('keringanan')"
                            >
                                <span class="text-sm font-semibold">
                                    Keringanan
                                </span>
                                <span class="text-xs text-slate-600">
                                    Nominal Rp 0, catatan wajib
                                </span>
                            </button>
                        </div>
                        <InputError :message="recordErrors.kind" />
                    </div>

                    <div v-if="recordForm.kind === 'bayar'" class="space-y-2">
                        <Label class="text-sm font-medium text-slate-900">
                            Metode Pembayaran
                            <span class="text-red-600" aria-hidden="true">
                                *
                            </span>
                        </Label>
                        <div
                            role="radiogroup"
                            aria-label="Metode pembayaran"
                            class="grid grid-cols-2 gap-2.5"
                        >
                            <button
                                type="button"
                                role="radio"
                                :aria-checked="recordForm.method === 'tunai'"
                                :disabled="recordForm.processing"
                                class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                :class="
                                    recordForm.method === 'tunai'
                                        ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                "
                                @click="setRecordMethod('tunai')"
                            >
                                <Banknote
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>Tunai</span>
                            </button>

                            <button
                                type="button"
                                role="radio"
                                :aria-checked="recordForm.method === 'transfer'"
                                :disabled="recordForm.processing"
                                class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                :class="
                                    recordForm.method === 'transfer'
                                        ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                "
                                @click="setRecordMethod('transfer')"
                            >
                                <CreditCard
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>Transfer</span>
                            </button>
                        </div>
                        <InputError :message="recordErrors.method" />
                    </div>
                </div>

                <div class="space-y-4">
                    <FormField
                        id="record-paid-on"
                        label="Tanggal Pencatatan"
                        :error="recordErrors.paid_on"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="recordForm.paid_on"
                                name="paid_on"
                                type="date"
                                required
                                :disabled="recordForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="record-note"
                        :label="
                            recordForm.kind === 'keringanan'
                                ? 'Keterangan Keringanan'
                                : 'Keterangan (opsional)'
                        "
                        :error="recordErrors.note"
                        :required="recordForm.kind === 'keringanan'"
                        :hint="
                            recordForm.kind === 'keringanan'
                                ? 'Wajib diisi untuk mencatat alasan pemberian keringanan.'
                                : undefined
                        "
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="recordForm.note"
                                name="note"
                                rows="2"
                                maxlength="500"
                                :disabled="recordForm.processing"
                                :required="recordForm.kind === 'keringanan'"
                                :placeholder="
                                    recordForm.kind === 'keringanan'
                                        ? 'Tuliskan alasan pemberian keringanan...'
                                        : 'Catatan tambahan pencatatan (opsional)'
                                "
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>
                </div>
            </div>

            <div
                class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-0.5">
                    <p class="text-sm font-medium text-slate-900">
                        {{ selectedMonths.length }} bulan dipilih
                    </p>
                    <p class="text-xs text-slate-600">
                        Total pencatatan:
                        <Money
                            :amount="selectedTotalAmount"
                            class="text-sm font-bold text-[#047857]"
                        />
                        <span v-if="recordForm.kind === 'keringanan'">
                            (Keringanan tanpa entri kas)
                        </span>
                    </p>
                </div>

                <Button
                    type="button"
                    class="min-h-11 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46]"
                    :disabled="
                        recordForm.processing || selectedMonths.length === 0
                    "
                    @click="openRecordConfirm"
                >
                    Simpan Pencatatan
                </Button>
            </div>
        </section>

        <section aria-labelledby="payment-history-heading" class="space-y-4">
            <h2
                id="payment-history-heading"
                class="text-base font-semibold text-slate-900"
            >
                Riwayat Pembayaran Iuran
            </h2>

            <DataTable
                :items="props.payments"
                :columns="tableColumns"
                row-key="public_id"
                :empty-title="emptyHistoryTitle"
                :empty-description="emptyHistoryDescription"
            >
                <template #toolbar>
                    <div
                        class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="grid gap-1.5">
                            <Label
                                for="filter-household"
                                class="text-xs font-medium text-slate-700"
                            >
                                Kartu Keluarga
                            </Label>
                            <Select
                                :model-value="filterForm.household"
                                @update:model-value="
                                    handleFilterHouseholdChange
                                "
                            >
                                <SelectTrigger
                                    id="filter-household"
                                    class="min-h-11 w-full"
                                >
                                    <SelectValue placeholder="Semua KK" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="ALL_SENTINEL">
                                        Semua KK
                                    </SelectItem>
                                    <SelectItem
                                        v-for="h in props.households"
                                        :key="h.public_id"
                                        :value="h.public_id"
                                    >
                                        {{ h.head_name }} - {{ h.address }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="filter-dues-type"
                                class="text-xs font-medium text-slate-700"
                            >
                                Jenis Iuran
                            </Label>
                            <Select
                                :model-value="filterForm.dues_type"
                                @update:model-value="handleFilterDuesTypeChange"
                            >
                                <SelectTrigger
                                    id="filter-dues-type"
                                    class="min-h-11 w-full"
                                >
                                    <SelectValue
                                        placeholder="Semua Jenis Iuran"
                                    />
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
                                for="filter-month"
                                class="text-xs font-medium text-slate-700"
                            >
                                Bulan Periode
                            </Label>
                            <Input
                                id="filter-month"
                                v-model="filterForm.month"
                                type="month"
                                @change="applyHistoryFilters"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="filter-status"
                                class="text-xs font-medium text-slate-700"
                            >
                                Status
                            </Label>
                            <div class="flex gap-2">
                                <Select
                                    :model-value="filterForm.status"
                                    @update:model-value="
                                        handleFilterStatusChange
                                    "
                                >
                                    <SelectTrigger
                                        id="filter-status"
                                        class="min-h-11 w-full"
                                    >
                                        <SelectValue
                                            placeholder="Semua Status"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="semua">
                                            Semua Status
                                        </SelectItem>
                                        <SelectItem value="aktif">
                                            Aktif
                                        </SelectItem>
                                        <SelectItem value="dibatalkan">
                                            Dibatalkan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>

                                <Button
                                    v-if="hasActiveHistoryFilters"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 shrink-0 rounded-xl border-slate-200 px-3"
                                    aria-label="Atur ulang filter riwayat"
                                    @click="resetHistoryFilters"
                                >
                                    <RotateCcw
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </div>
                        </div>
                    </div>
                </template>

                <template #empty-action>
                    <Button
                        v-if="hasActiveHistoryFilters"
                        type="button"
                        variant="outline"
                        class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                        @click="resetHistoryFilters"
                    >
                        <RotateCcw class="size-4" aria-hidden="true" />
                        <span>Tampilkan Semua Pembayaran</span>
                    </Button>
                </template>

                <template #cell-household="{ row }">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="font-semibold text-slate-900">
                                {{ row.household_head_name }}
                            </p>
                            <span
                                v-if="row.is_self_household"
                                class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                            >
                                KK Sendiri
                            </span>
                        </div>
                        <p class="text-xs text-slate-600">
                            {{ row.household_address }}
                        </p>
                    </div>
                </template>

                <template #cell-dues="{ row }">
                    <div class="space-y-0.5">
                        <p class="font-medium text-slate-900">
                            {{ row.dues_type_name }}
                        </p>
                        <p class="text-xs text-slate-600">
                            <MonthLabel :value="row.period_month" />
                        </p>
                    </div>
                </template>

                <template #cell-payment="{ row }">
                    <div class="space-y-0.5">
                        <p class="font-semibold text-slate-900">
                            <Money :amount="row.amount" />
                        </p>
                        <p class="text-xs text-slate-600">
                            {{
                                row.method === 'transfer' ? 'Transfer' : 'Tunai'
                            }}
                            -
                            <DateLabel
                                :value="row.paid_on"
                                :show-time="false"
                            />
                        </p>
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge
                                module="pembayaran"
                                :status="row.status"
                                :sub-type="row.kind"
                            />
                        </div>
                        <p class="text-xs text-slate-600">
                            Dicatat oleh {{ row.recorded_by_name }}
                        </p>
                        <p
                            v-if="row.note"
                            class="text-xs break-words text-slate-700"
                        >
                            Catatan: {{ row.note }}
                        </p>
                        <p
                            v-if="row.replaces_payment_public_id"
                            class="text-xs text-slate-600"
                        >
                            Pengganti transaksi sebelumnya
                        </p>
                        <div
                            v-if="row.status === 'dibatalkan'"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                        >
                            <p class="font-medium">
                                Dibatalkan oleh {{ row.voided_by_name ?? '-' }}
                                <template v-if="row.voided_at">
                                    pada
                                    <DateLabel
                                        :value="row.voided_at"
                                        show-time
                                    />
                                </template>
                            </p>
                            <p
                                v-if="row.void_reason"
                                class="mt-0.5 break-words"
                            >
                                Alasan: {{ row.void_reason }}
                            </p>
                        </div>
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <Button
                        v-if="row.can.void"
                        type="button"
                        variant="outline"
                        class="min-h-11 rounded-xl border-red-200 bg-[#FEE2E2] px-3 text-[#B91C1C] hover:bg-red-200/80"
                        @click="openVoidDialog(row)"
                    >
                        Batalkan
                    </Button>
                </template>

                <template #mobile-card="{ row }">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <p
                                        class="text-sm font-semibold text-slate-900"
                                    >
                                        {{ row.household_head_name }}
                                    </p>
                                    <span
                                        v-if="row.is_self_household"
                                        class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                                    >
                                        KK Sendiri
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600">
                                    {{ row.household_address }}
                                </p>
                            </div>
                            <StatusBadge
                                module="pembayaran"
                                :status="row.status"
                                :sub-type="row.kind"
                            />
                        </div>

                        <div
                            class="grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                        >
                            <div>
                                <p class="text-slate-500">Jenis &amp; Bulan</p>
                                <p class="mt-0.5 font-medium text-slate-900">
                                    {{ row.dues_type_name }}
                                </p>
                                <p class="text-slate-700">
                                    <MonthLabel :value="row.period_month" />
                                </p>
                            </div>
                            <div>
                                <p class="text-slate-500">
                                    Nominal &amp; Bayar
                                </p>
                                <p class="mt-0.5 font-semibold text-slate-900">
                                    <Money :amount="row.amount" />
                                </p>
                                <p class="text-slate-700">
                                    {{
                                        row.method === 'transfer'
                                            ? 'Transfer'
                                            : 'Tunai'
                                    }}
                                    -
                                    <DateLabel
                                        :value="row.paid_on"
                                        :show-time="false"
                                    />
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-slate-600">
                            Dicatat oleh {{ row.recorded_by_name }}
                        </p>

                        <p
                            v-if="row.note"
                            class="text-xs break-words text-slate-700"
                        >
                            Catatan: {{ row.note }}
                        </p>

                        <p
                            v-if="row.replaces_payment_public_id"
                            class="text-xs text-slate-600"
                        >
                            Pengganti transaksi sebelumnya
                        </p>

                        <div
                            v-if="row.status === 'dibatalkan'"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                        >
                            <p class="font-medium">
                                Dibatalkan oleh {{ row.voided_by_name ?? '-' }}
                                <template v-if="row.voided_at">
                                    pada
                                    <DateLabel
                                        :value="row.voided_at"
                                        show-time
                                    />
                                </template>
                            </p>
                            <p
                                v-if="row.void_reason"
                                class="mt-0.5 break-words"
                            >
                                Alasan: {{ row.void_reason }}
                            </p>
                        </div>

                        <Button
                            v-if="row.can.void"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full rounded-xl border-red-200 bg-[#FEE2E2] text-[#B91C1C] hover:bg-red-200/80"
                            @click="openVoidDialog(row)"
                        >
                            Batalkan
                        </Button>
                    </div>
                </template>
            </DataTable>
        </section>

        <ConfirmDialog
            :open="recordConfirmOpen"
            :title="
                recordForm.kind === 'keringanan'
                    ? 'Konfirmasi Catat Keringanan'
                    : 'Konfirmasi Catat Pembayaran'
            "
            :description="recordConfirmDescription"
            confirm-label="Simpan Pencatatan"
            :processing="recordForm.processing"
            @update:open="recordConfirmOpen = $event"
            @confirm="submitRecordPayment"
        />

        <Dialog
            :open="voidTarget !== null"
            @update:open="handleVoidDialogOpenChange"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <form
                    v-if="voidTarget"
                    class="grid gap-4"
                    @submit.prevent="submitVoidPayment"
                >
                    <DialogHeader>
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-[#DC2626]"
                                aria-hidden="true"
                            >
                                <AlertTriangle class="size-5" />
                            </div>
                            <div class="min-w-0 flex-1 text-left">
                                <DialogTitle class="text-slate-900">
                                    Batalkan Pembayaran Iuran
                                </DialogTitle>
                                <DialogDescription class="mt-1 text-slate-600">
                                    {{ voidTarget.household_head_name }} -
                                    {{ voidTarget.dues_type_name }} ({{
                                        formatMonthLabel(
                                            voidTarget.period_month,
                                        )
                                    }})
                                </DialogDescription>
                            </div>
                        </div>
                    </DialogHeader>

                    <div
                        class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-amber-700"
                            aria-hidden="true"
                        />
                        <p>
                            Pembatalan bersifat aman untuk audit: catatan asli
                            tetap disimpan dengan status Dibatalkan dan tidak
                            dihapus dari histori. Untuk pembayaran kas, sistem
                            otomatis membuat entri kas pembalik bertanggal hari
                            ini (<DateLabel
                                :value="props.today"
                                :show-time="false"
                            />).
                        </p>
                    </div>

                    <Alert
                        v-if="voidGeneralError"
                        variant="destructive"
                        role="alert"
                        class="rounded-xl border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle class="size-4" aria-hidden="true" />
                        <AlertDescription>{{
                            voidGeneralError
                        }}</AlertDescription>
                    </Alert>

                    <FormField
                        id="void-reason"
                        label="Alasan Pembatalan"
                        :error="voidErrors.void_reason"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="voidForm.void_reason"
                                name="void_reason"
                                rows="3"
                                maxlength="500"
                                required
                                :disabled="voidForm.processing"
                                placeholder="Tuliskan alasan pembatalan transaksi ini..."
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3"
                    >
                        <Label
                            for="void-use-replacement"
                            class="cursor-pointer text-sm font-medium text-slate-900"
                        >
                            Catat pembayaran pengganti sekaligus
                        </Label>
                        <Switch
                            id="void-use-replacement"
                            :model-value="voidForm.use_replacement"
                            :disabled="voidForm.processing"
                            @update:model-value="
                                (val) => {
                                    voidForm.use_replacement = Boolean(val);
                                }
                            "
                        />
                    </div>

                    <div
                        v-if="voidForm.use_replacement"
                        class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <p class="text-xs font-semibold text-slate-900">
                            Detail Pencatatan Pengganti
                        </p>

                        <div class="space-y-2">
                            <Label class="text-sm font-medium text-slate-900">
                                Jenis Pencatatan Pengganti
                            </Label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    class="min-h-11 cursor-pointer rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                                    :class="
                                        voidForm.replacement_kind === 'bayar'
                                            ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                            : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                    "
                                    @click="voidForm.replacement_kind = 'bayar'"
                                >
                                    Pembayaran Normal
                                </button>
                                <button
                                    type="button"
                                    class="min-h-11 cursor-pointer rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                                    :class="
                                        voidForm.replacement_kind ===
                                        'keringanan'
                                            ? 'border-[#047857] bg-[#ECFDF5] text-[#065F46]'
                                            : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                    "
                                    @click="
                                        voidForm.replacement_kind = 'keringanan'
                                    "
                                >
                                    Keringanan
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <FormField
                                id="replacement-paid-on"
                                label="Tanggal Pencatatan"
                                :error="
                                    voidErrors['replacement.paid_on'] ??
                                    voidErrors.paid_on
                                "
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="voidForm.replacement_paid_on"
                                        type="date"
                                        required
                                        :disabled="voidForm.processing"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                v-if="voidForm.replacement_kind === 'bayar'"
                                id="replacement-method"
                                label="Metode"
                                :error="voidErrors['replacement.method']"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="voidForm.replacement_method"
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="tunai">
                                                Tunai
                                            </SelectItem>
                                            <SelectItem value="transfer">
                                                Transfer
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="replacement-dues-type"
                                label="Jenis Iuran"
                                :error="
                                    voidErrors[
                                        'replacement.dues_type_public_id'
                                    ]
                                "
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="
                                            voidForm.replacement_dues_type_public_id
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
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="dt in props.dues_types"
                                                :key="dt.public_id"
                                                :value="dt.public_id"
                                            >
                                                {{ dt.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="replacement-period-month"
                                label="Bulan Periode"
                                :error="voidErrors['replacement.period_month']"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="
                                            voidForm.replacement_period_month
                                        "
                                        type="month"
                                        required
                                        :disabled="voidForm.processing"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>

                        <FormField
                            id="replacement-note"
                            :label="
                                voidForm.replacement_kind === 'keringanan'
                                    ? 'Keterangan Keringanan Pengganti'
                                    : 'Keterangan Pengganti (opsional)'
                            "
                            :error="
                                voidErrors['replacement.note'] ??
                                voidErrors.note
                            "
                            :required="
                                voidForm.replacement_kind === 'keringanan'
                            "
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea
                                    :id="id"
                                    v-model="voidForm.replacement_note"
                                    rows="2"
                                    maxlength="500"
                                    :required="
                                        voidForm.replacement_kind ===
                                        'keringanan'
                                    "
                                    :disabled="voidForm.processing"
                                    placeholder="Keterangan untuk transaksi pengganti..."
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="voidForm.processing"
                            @click="handleVoidDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            class="min-h-11 rounded-xl bg-[#DC2626] text-white hover:bg-red-700"
                            :disabled="voidForm.processing"
                        >
                            <Spinner v-if="voidForm.processing" />
                            <span>Konfirmasi Batalkan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
