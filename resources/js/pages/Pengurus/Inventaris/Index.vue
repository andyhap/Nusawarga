<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, Pencil, Plus, RotateCcw, Search, X } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    FormField,
    StatusBadge,
} from '@/components/shared';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { getStatusMeta } from '@/lib/status';
import {
    index as indexPengurusInventaris,
    store as storeInventoryItem,
    update as updateInventoryItem,
} from '@/routes/pengurus/inventaris';
import { show as showHousehold } from '@/routes/pengurus/kk';
import {
    approve as approveLoan,
    borrowed as markLoanBorrowed,
    cancel as cancelLoan,
    reject as rejectLoan,
    returned as markLoanReturned,
} from '@/routes/pengurus/peminjaman';
import type {
    InventoryCondition,
    InventoryLoanStatus,
    PengurusInventarisIndexProps,
    PengurusInventoryItemRow,
    PengurusInventoryLoanRow,
} from '@/types/pages/Inventaris';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

type LoanStatusFilter = 'semua' | InventoryLoanStatus;
type SimpleLoanAction = 'approve' | 'cancel' | 'mark_borrowed';

interface PendingLoanAction {
    mode: SimpleLoanAction;
    loan: PengurusInventoryLoanRow;
}

const props = defineProps<PengurusInventarisIndexProps>();

const activeTab = ref<'peminjaman' | 'barang'>(props.filters.tab);
const selectedLoanStatus = ref<LoanStatusFilter>(props.filters.status);
const itemSearchQuery = ref(props.filters.q);
const isFiltering = ref(false);

watch(
    () => props.filters,
    (next) => {
        activeTab.value = next.tab;
        selectedLoanStatus.value = next.status;
        itemSearchQuery.value = next.q;
    },
    { deep: true },
);

const loanColumns: DataTableColumn[] = [
    {
        key: 'item',
        label: 'Barang & Unit',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'borrower',
        label: 'Peminjam',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'schedule',
        label: 'Tanggal & Keperluan',
        class: 'max-w-xs align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status & Riwayat',
        class: 'max-w-xs align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-normal',
    },
];

const itemColumns: DataTableColumn[] = [
    {
        key: 'item',
        label: 'Barang',
        class: 'max-w-sm align-top whitespace-normal',
    },
    {
        key: 'total_units',
        label: 'Unit',
        class: 'align-top whitespace-nowrap tabular-nums',
    },
    {
        key: 'condition',
        label: 'Kondisi',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'is_active',
        label: 'Status',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'active_loans_count',
        label: 'Peminjaman Aktif',
        class: 'align-top whitespace-nowrap tabular-nums',
    },
    {
        key: 'updated_at',
        label: 'Diperbarui',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-nowrap',
    },
];

const isLoanFiltered = computed(() => props.filters.status !== 'semua');
const hasItemSearch = computed(() => props.filters.q.trim() !== '');

const loanEmptyDescription = computed(() =>
    isLoanFiltered.value
        ? 'Tidak ada pengajuan peminjaman dengan status yang dipilih.'
        : `Pengajuan peminjaman barang dari warga ${rtLabel.value} akan ditampilkan di sini.`,
);

const itemEmptyTitle = computed(() =>
    hasItemSearch.value
        ? 'Barang tidak ditemukan'
        : 'Belum ada barang inventaris',
);

const itemEmptyDescription = computed(() =>
    hasItemSearch.value
        ? 'Coba ubah kata kunci pencarian untuk menemukan barang inventaris.'
        : 'Tambahkan barang inventaris RT agar warga dapat melihat ketersediaan dan mengajukan peminjaman.',
);

function loanStatusLabel(status: LoanStatusFilter): string {
    if (status === 'semua') {
        return 'Semua Status';
    }

    return getStatusMeta('peminjaman', status).label;
}

function conditionLabel(condition: InventoryCondition): string {
    return getStatusMeta('kondisi_barang', condition).label;
}

function hasAnyLoanAction(loan: PengurusInventoryLoanRow): boolean {
    return (
        loan.can.approve ||
        loan.can.reject ||
        loan.can.cancel ||
        loan.can.mark_borrowed ||
        loan.can.mark_returned
    );
}

function visitIndex(params: {
    tab: 'peminjaman' | 'barang';
    status?: LoanStatusFilter;
    q?: string;
}): void {
    const query: Record<string, string> = {
        tab: params.tab,
    };

    const nextStatus = params.status ?? props.filters.status;
    const nextQ = (params.q ?? props.filters.q).trim();

    if (nextStatus !== 'semua') {
        query.status = nextStatus;
    }

    if (nextQ !== '') {
        query.q = nextQ;
    }

    router.get(indexPengurusInventaris().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            isFiltering.value = true;
        },
        onFinish: () => {
            isFiltering.value = false;
        },
    });
}

function handleTabChange(nextTab: string | number): void {
    const targetTab = nextTab === 'barang' ? 'barang' : 'peminjaman';
    activeTab.value = targetTab;
    visitIndex({ tab: targetTab });
}

function handleLoanStatusChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    const nextStatus = value as LoanStatusFilter;
    selectedLoanStatus.value = nextStatus;
    visitIndex({ tab: 'peminjaman', status: nextStatus });
}

function submitItemSearch(): void {
    if (isFiltering.value) {
        return;
    }

    visitIndex({ tab: 'barang', q: itemSearchQuery.value });
}

function resetItemSearch(): void {
    itemSearchQuery.value = '';
    visitIndex({ tab: 'barang', q: '' });
}

const loanActionError = ref<string | null>(null);
const loanErrorBanner = ref<HTMLElement | null>(null);
const pendingAction = ref<PendingLoanAction | null>(null);
const actionProcessing = ref(false);

function showLoanActionError(message: string): void {
    loanActionError.value = message;
    void nextTick(() => {
        const prefersReducedMotion =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        loanErrorBanner.value?.scrollIntoView({
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
            block: 'center',
        });
        loanErrorBanner.value?.focus({ preventScroll: true });
    });
}

const SIMPLE_ACTION_CONFIG: Record<
    SimpleLoanAction,
    {
        title: string;
        confirmLabel: string;
        variant: 'default' | 'destructive';
    }
> = {
    approve: {
        title: 'Setujui Pengajuan Peminjaman?',
        confirmLabel: 'Setujui',
        variant: 'default',
    },
    cancel: {
        title: 'Batalkan Peminjaman yang Disetujui?',
        confirmLabel: 'Ya, Batalkan',
        variant: 'destructive',
    },
    mark_borrowed: {
        title: 'Tandai Barang Sedang Dipinjam?',
        confirmLabel: 'Tandai Dipinjam',
        variant: 'default',
    },
};

const pendingActionMeta = computed(() => {
    if (!pendingAction.value) {
        return null;
    }

    const { mode, loan } = pendingAction.value;
    const base = SIMPLE_ACTION_CONFIG[mode];

    let description = '';
    if (mode === 'approve') {
        description = `Peminjaman ${loan.item_name} (${loan.quantity} unit) oleh ${loan.borrower.head_name} untuk ${loan.start_date} s.d. ${loan.end_date} akan disetujui setelah pemeriksaan stok server.`;
    } else if (mode === 'cancel') {
        description = `Peminjaman ${loan.item_name} (${loan.quantity} unit) milik ${loan.borrower.head_name} akan dibatalkan dan stok kembali tersedia.`;
    } else {
        description = `Konfirmasi bahwa ${loan.item_name} (${loan.quantity} unit) telah diserahkan kepada ${loan.borrower.head_name}.`;
    }

    return {
        ...base,
        description,
    };
});

function openSimpleAction(
    mode: SimpleLoanAction,
    loan: PengurusInventoryLoanRow,
): void {
    loanActionError.value = null;
    pendingAction.value = { mode, loan };
}

function handleSimpleActionOpenChange(nextOpen: boolean): void {
    if (actionProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        pendingAction.value = null;
    }
}

function resolveSimpleActionUrl(action: PendingLoanAction): string {
    if (action.mode === 'approve') {
        return approveLoan(action.loan.public_id).url;
    }

    if (action.mode === 'cancel') {
        return cancelLoan(action.loan.public_id).url;
    }

    return markLoanBorrowed(action.loan.public_id).url;
}

function confirmSimpleAction(): void {
    if (!pendingAction.value || actionProcessing.value) {
        return;
    }

    loanActionError.value = null;
    const url = resolveSimpleActionUrl(pendingAction.value);

    router.post(
        url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                actionProcessing.value = true;
            },
            onSuccess: () => {
                pendingAction.value = null;
            },
            onError: (errors) => {
                const record = errors as Record<string, string | undefined>;
                pendingAction.value = null;
                showLoanActionError(
                    record.quantity ??
                        record.status ??
                        record.decision_note ??
                        'Aksi peminjaman tidak dapat diproses saat ini.',
                );
            },
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

const rejectTarget = ref<PengurusInventoryLoanRow | null>(null);
const rejectProcessing = ref(false);
const rejectReasonError = ref<string | undefined>(undefined);

const rejectDescription = computed(() => {
    if (!rejectTarget.value) {
        return '';
    }

    return `Tolak pengajuan peminjaman ${rejectTarget.value.item_name} (${rejectTarget.value.quantity} unit) oleh ${rejectTarget.value.borrower.head_name}. Alasan penolakan akan dikirim ke warga.`;
});

function openRejectDialog(loan: PengurusInventoryLoanRow): void {
    if (!loan.can.reject) {
        return;
    }

    loanActionError.value = null;
    rejectReasonError.value = undefined;
    rejectTarget.value = loan;
}

function handleRejectDialogOpenChange(nextOpen: boolean): void {
    if (rejectProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        rejectTarget.value = null;
        rejectReasonError.value = undefined;
    }
}

function confirmRejectLoan(payload: { reason: string }): void {
    if (!rejectTarget.value || rejectProcessing.value) {
        return;
    }

    rejectReasonError.value = undefined;

    router.post(
        rejectLoan(rejectTarget.value.public_id).url,
        { decision_note: payload.reason },
        {
            preserveScroll: true,
            onStart: () => {
                rejectProcessing.value = true;
            },
            onSuccess: () => {
                rejectTarget.value = null;
                rejectReasonError.value = undefined;
            },
            onError: (errors) => {
                const record = errors as Record<string, string | undefined>;

                if (record.decision_note) {
                    rejectReasonError.value = record.decision_note;

                    return;
                }

                rejectTarget.value = null;
                showLoanActionError(
                    record.status ??
                        'Pengajuan peminjaman tidak dapat ditolak saat ini.',
                );
            },
            onFinish: () => {
                rejectProcessing.value = false;
            },
        },
    );
}

const returnTarget = ref<PengurusInventoryLoanRow | null>(null);
const returnForm = useForm<{
    return_condition: InventoryCondition;
    return_note: string;
    update_item_condition: boolean;
}>({
    return_condition: props.conditions[0] ?? 'baik',
    return_note: '',
    update_item_condition: false,
});

const returnErrors = computed(
    () => returnForm.errors as Record<string, string | undefined>,
);

function openReturnDialog(loan: PengurusInventoryLoanRow): void {
    if (!loan.can.mark_returned) {
        return;
    }

    loanActionError.value = null;
    returnForm.clearErrors();
    returnForm.return_condition = props.conditions[0] ?? 'baik';
    returnForm.return_note = '';
    returnForm.update_item_condition = false;
    returnTarget.value = loan;
}

function handleReturnDialogOpenChange(nextOpen: boolean): void {
    if (returnForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        returnTarget.value = null;
        returnForm.clearErrors();
    }
}

function submitReturnLoan(): void {
    if (!returnTarget.value || returnForm.processing) {
        return;
    }

    returnForm.post(markLoanReturned(returnTarget.value.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            returnTarget.value = null;
            returnForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const itemDialogOpen = ref(false);
const editingItem = ref<PengurusInventoryItemRow | null>(null);
const itemForm = useForm<{
    name: string;
    description: string;
    total_units: number;
    condition: InventoryCondition;
    is_active: boolean;
}>({
    name: '',
    description: '',
    total_units: 1,
    condition: props.conditions[0] ?? 'baik',
    is_active: true,
});

const isEditingItem = computed(() => editingItem.value !== null);
const itemErrors = computed(
    () => itemForm.errors as Record<string, string | undefined>,
);

function openCreateItemDialog(): void {
    if (!props.can.create_item) {
        return;
    }

    editingItem.value = null;
    itemForm.clearErrors();
    itemForm.name = '';
    itemForm.description = '';
    itemForm.total_units = 1;
    itemForm.condition = props.conditions[0] ?? 'baik';
    itemForm.is_active = true;
    itemDialogOpen.value = true;
}

function openEditItemDialog(row: PengurusInventoryItemRow): void {
    if (!row.can.update) {
        return;
    }

    editingItem.value = row;
    itemForm.clearErrors();
    itemForm.name = row.name;
    itemForm.description = row.description ?? '';
    itemForm.total_units = row.total_units;
    itemForm.condition = row.condition;
    itemForm.is_active = row.is_active;
    itemDialogOpen.value = true;
}

function handleItemDialogOpenChange(nextOpen: boolean): void {
    if (itemForm.processing && !nextOpen) {
        return;
    }

    itemDialogOpen.value = nextOpen;

    if (!nextOpen) {
        editingItem.value = null;
        itemForm.clearErrors();
    }
}

function submitItemForm(): void {
    if (itemForm.processing) {
        return;
    }

    if (editingItem.value) {
        itemForm.put(updateInventoryItem(editingItem.value.public_id).url, {
            preserveScroll: true,
            onSuccess: () => {
                itemDialogOpen.value = false;
                editingItem.value = null;
                itemForm.reset();
            },
            onError: (errors) => {
                void nextTick(() => focusFirstError(errors));
            },
        });

        return;
    }

    itemForm.post(storeInventoryItem().url, {
        preserveScroll: true,
        onSuccess: () => {
            itemDialogOpen.value = false;
            itemForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}
</script>

<template>
    <Head title="Kelola Inventaris & Peminjaman" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Kelola Inventaris &amp; Peminjaman
            </h1>
            <p class="text-sm text-slate-600">
                Kelola daftar barang inventaris {{ rtLabel }} serta antrian
                peminjaman warga.
            </p>
        </header>

        <Tabs
            :model-value="activeTab"
            class="space-y-4"
            @update:model-value="handleTabChange"
        >
            <TabsList class="w-full sm:w-fit">
                <TabsTrigger
                    value="peminjaman"
                    class="min-h-11 flex-1 sm:min-h-11 sm:flex-initial"
                >
                    Antrian Peminjaman
                </TabsTrigger>
                <TabsTrigger
                    value="barang"
                    class="min-h-11 flex-1 sm:min-h-11 sm:flex-initial"
                >
                    Daftar Barang
                </TabsTrigger>
            </TabsList>

            <TabsContent value="peminjaman" class="mt-0 space-y-4">
                <div
                    v-if="loanActionError"
                    ref="loanErrorBanner"
                    tabindex="-1"
                    role="alert"
                    class="flex items-start justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-950 focus:outline-none"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <AlertCircle
                            class="mt-0.5 size-5 shrink-0 text-[#DC2626]"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 space-y-0.5">
                            <p class="font-semibold">
                                Aksi Peminjaman Tidak Dapat Diproses
                            </p>
                            <p class="leading-relaxed break-words text-red-900">
                                {{ loanActionError }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        aria-label="Tutup pesan error"
                        class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl text-red-700 transition-colors hover:bg-red-100 focus-visible:ring-2 focus-visible:ring-[#DC2626] focus-visible:outline-none"
                        @click="loanActionError = null"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </button>
                </div>

                <DataTable
                    :items="props.loans"
                    :columns="loanColumns"
                    row-key="public_id"
                    empty-title="Belum ada pengajuan peminjaman"
                    :empty-description="loanEmptyDescription"
                >
                    <template #toolbar>
                        <div
                            class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between"
                        >
                            <div class="grid w-full gap-1.5 sm:max-w-xs">
                                <Label
                                    for="pengurus-loan-status"
                                    class="text-sm font-medium text-slate-900"
                                >
                                    Filter Status Peminjaman
                                </Label>
                                <Select
                                    :model-value="selectedLoanStatus"
                                    :disabled="isFiltering"
                                    @update:model-value="handleLoanStatusChange"
                                >
                                    <SelectTrigger
                                        id="pengurus-loan-status"
                                        class="min-h-11 w-full rounded-xl bg-white sm:min-h-11"
                                    >
                                        <SelectValue
                                            placeholder="Pilih status"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="semua">
                                            Semua Status
                                        </SelectItem>
                                        <SelectItem
                                            v-for="status in props.statuses"
                                            :key="status"
                                            :value="status"
                                        >
                                            {{ loanStatusLabel(status) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div
                                v-if="isLoanFiltered"
                                class="flex items-center"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    :disabled="isFiltering"
                                    class="min-h-11 w-full rounded-xl border-slate-200 sm:w-auto"
                                    @click="handleLoanStatusChange('semua')"
                                >
                                    Tampilkan Semua Status
                                </Button>
                            </div>
                        </div>
                    </template>

                    <template #empty-action>
                        <Button
                            v-if="isLoanFiltered"
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            @click="handleLoanStatusChange('semua')"
                        >
                            Tampilkan Semua Status
                        </Button>
                    </template>

                    <template #cell-item="{ row }">
                        <div class="space-y-0.5">
                            <p class="font-semibold text-slate-900">
                                {{ row.item_name }}
                            </p>
                            <p class="text-xs text-slate-600 tabular-nums">
                                {{ row.quantity }} /
                                {{ row.item_total_units }} unit
                            </p>
                        </div>
                    </template>

                    <template #cell-borrower="{ row }">
                        <div class="space-y-1">
                            <Link
                                :href="
                                    showHousehold(
                                        row.borrower.household_public_id,
                                    ).url
                                "
                                class="inline-flex min-h-11 items-center font-semibold text-[#047857] underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            >
                                {{ row.borrower.head_name }}
                            </Link>
                            <p class="text-xs break-words text-slate-600">
                                {{ row.borrower.address }}
                            </p>
                        </div>
                    </template>

                    <template #cell-schedule="{ row }">
                        <div class="space-y-1.5">
                            <p class="text-sm font-medium text-slate-900">
                                <DateLabel
                                    :value="row.start_date"
                                    :show-time="false"
                                />
                                <span> s.d. </span>
                                <DateLabel
                                    :value="row.end_date"
                                    :show-time="false"
                                />
                            </p>
                            <p class="text-xs break-words text-slate-700">
                                {{ row.purpose }}
                            </p>
                        </div>
                    </template>

                    <template #cell-status="{ row }">
                        <div class="space-y-2">
                            <StatusBadge
                                module="peminjaman"
                                :status="row.status"
                            />

                            <div
                                v-if="row.decided_by_name"
                                class="text-xs text-slate-600"
                            >
                                <span>Oleh {{ row.decided_by_name }}</span>
                                <span v-if="row.decided_at">
                                    (<DateLabel
                                        :value="row.decided_at"
                                        show-time
                                    />)
                                </span>
                            </div>

                            <p
                                v-if="row.decision_note"
                                class="text-xs break-words text-slate-700"
                            >
                                <span class="font-semibold text-slate-900">
                                    Catatan:
                                </span>
                                {{ row.decision_note }}
                            </p>

                            <p
                                v-if="row.borrowed_at"
                                class="text-xs text-slate-600"
                            >
                                Diambil:
                                <DateLabel :value="row.borrowed_at" show-time />
                            </p>

                            <div
                                v-if="
                                    row.returned_at ||
                                    row.return_condition ||
                                    row.return_note
                                "
                                class="space-y-1 text-xs text-slate-700"
                            >
                                <p
                                    v-if="row.returned_at"
                                    class="text-slate-600"
                                >
                                    Kembali:
                                    <DateLabel
                                        :value="row.returned_at"
                                        show-time
                                    />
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
                                    class="break-words text-slate-700"
                                >
                                    {{ row.return_note }}
                                </p>
                            </div>
                        </div>
                    </template>

                    <template #cell-actions="{ row }">
                        <div
                            v-if="hasAnyLoanAction(row)"
                            class="flex flex-wrap justify-end gap-2"
                        >
                            <Button
                                v-if="row.can.approve"
                                type="button"
                                class="min-h-11 rounded-xl bg-[#047857] px-3.5 text-white hover:bg-[#065F46]"
                                @click="openSimpleAction('approve', row)"
                            >
                                Setujui
                            </Button>

                            <Button
                                v-if="row.can.reject"
                                type="button"
                                variant="destructive"
                                class="min-h-11 rounded-xl bg-[#DC2626] px-3.5 text-white hover:bg-red-700"
                                @click="openRejectDialog(row)"
                            >
                                Tolak
                            </Button>

                            <Button
                                v-if="row.can.mark_borrowed"
                                type="button"
                                class="min-h-11 rounded-xl bg-[#047857] px-3.5 text-white hover:bg-[#065F46]"
                                @click="openSimpleAction('mark_borrowed', row)"
                            >
                                Tandai Dipinjam
                            </Button>

                            <Button
                                v-if="row.can.cancel"
                                type="button"
                                variant="destructive"
                                class="min-h-11 rounded-xl bg-[#DC2626] px-3.5 text-white hover:bg-red-700"
                                @click="openSimpleAction('cancel', row)"
                            >
                                Batalkan
                            </Button>

                            <Button
                                v-if="row.can.mark_returned"
                                type="button"
                                class="min-h-11 rounded-xl bg-[#047857] px-3.5 text-white hover:bg-[#065F46]"
                                @click="openReturnDialog(row)"
                            >
                                Tandai Dikembalikan
                            </Button>
                        </div>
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
                                        {{ row.quantity }} /
                                        {{ row.item_total_units }} unit
                                    </p>
                                </div>

                                <StatusBadge
                                    module="peminjaman"
                                    :status="row.status"
                                    class="shrink-0"
                                />
                            </div>

                            <div
                                class="space-y-1 border-t border-slate-100 pt-3 text-xs"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span class="shrink-0 text-slate-600">
                                        Peminjam
                                    </span>
                                    <Link
                                        :href="
                                            showHousehold(
                                                row.borrower
                                                    .household_public_id,
                                            ).url
                                        "
                                        class="inline-flex min-h-11 min-w-0 items-center text-right font-semibold break-words text-[#047857] underline-offset-4 hover:underline"
                                    >
                                        {{ row.borrower.head_name }}
                                    </Link>
                                </div>
                                <p class="break-words text-slate-600">
                                    {{ row.borrower.address }}
                                </p>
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
                                    row.decided_by_name ||
                                    row.decision_note ||
                                    row.borrowed_at ||
                                    row.returned_at ||
                                    row.return_condition ||
                                    row.return_note
                                "
                                class="space-y-1.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700"
                            >
                                <p v-if="row.decided_by_name">
                                    Diputuskan oleh {{ row.decided_by_name }}
                                    <span v-if="row.decided_at">
                                        (<DateLabel
                                            :value="row.decided_at"
                                            show-time
                                        />)
                                    </span>
                                </p>

                                <p v-if="row.decision_note" class="break-words">
                                    <span class="font-semibold text-slate-900">
                                        Catatan:
                                    </span>
                                    {{ row.decision_note }}
                                </p>

                                <p v-if="row.borrowed_at">
                                    Diambil:
                                    <DateLabel
                                        :value="row.borrowed_at"
                                        show-time
                                    />
                                </p>

                                <p v-if="row.returned_at">
                                    Dikembalikan:
                                    <DateLabel
                                        :value="row.returned_at"
                                        show-time
                                    />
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

                                <p v-if="row.return_note" class="break-words">
                                    {{ row.return_note }}
                                </p>
                            </div>

                            <div
                                v-if="hasAnyLoanAction(row)"
                                class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:flex-wrap"
                            >
                                <Button
                                    v-if="row.can.approve"
                                    type="button"
                                    class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto sm:flex-1"
                                    @click="openSimpleAction('approve', row)"
                                >
                                    Setujui
                                </Button>

                                <Button
                                    v-if="row.can.reject"
                                    type="button"
                                    variant="destructive"
                                    class="min-h-11 w-full rounded-xl bg-[#DC2626] text-white hover:bg-red-700 sm:w-auto sm:flex-1"
                                    @click="openRejectDialog(row)"
                                >
                                    Tolak
                                </Button>

                                <Button
                                    v-if="row.can.mark_borrowed"
                                    type="button"
                                    class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto sm:flex-1"
                                    @click="
                                        openSimpleAction('mark_borrowed', row)
                                    "
                                >
                                    Tandai Dipinjam
                                </Button>

                                <Button
                                    v-if="row.can.cancel"
                                    type="button"
                                    variant="destructive"
                                    class="min-h-11 w-full rounded-xl bg-[#DC2626] text-white hover:bg-red-700 sm:w-auto sm:flex-1"
                                    @click="openSimpleAction('cancel', row)"
                                >
                                    Batalkan
                                </Button>

                                <Button
                                    v-if="row.can.mark_returned"
                                    type="button"
                                    class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto sm:flex-1"
                                    @click="openReturnDialog(row)"
                                >
                                    Tandai Dikembalikan
                                </Button>
                            </div>
                        </div>
                    </template>
                </DataTable>
            </TabsContent>

            <TabsContent value="barang" class="mt-0 space-y-4">
                <DataTable
                    :items="props.items"
                    :columns="itemColumns"
                    row-key="public_id"
                    :empty-title="itemEmptyTitle"
                    :empty-description="itemEmptyDescription"
                >
                    <template #toolbar>
                        <form
                            class="rounded-2xl border border-slate-200 bg-white p-4"
                            @submit.prevent="submitItemSearch"
                        >
                            <div
                                class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between"
                            >
                                <div
                                    class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-end"
                                >
                                    <div class="grid min-w-0 flex-1 gap-1.5">
                                        <Label
                                            for="pengurus-barang-q"
                                            class="text-sm font-medium text-slate-900"
                                        >
                                            Cari Barang Inventaris
                                        </Label>
                                        <div class="relative">
                                            <Search
                                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                                aria-hidden="true"
                                            />
                                            <Input
                                                id="pengurus-barang-q"
                                                v-model="itemSearchQuery"
                                                type="search"
                                                placeholder="Cari nama atau deskripsi barang..."
                                                class="min-h-11 rounded-xl pl-9 sm:min-h-11"
                                            />
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            :disabled="isFiltering"
                                            class="min-h-11 flex-1 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:flex-initial"
                                        >
                                            <Spinner v-if="isFiltering" />
                                            <span>Cari</span>
                                        </Button>

                                        <Button
                                            v-if="hasItemSearch"
                                            type="button"
                                            variant="outline"
                                            :disabled="isFiltering"
                                            class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                            @click="resetItemSearch"
                                        >
                                            <RotateCcw
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                            <span>Reset</span>
                                        </Button>
                                    </div>
                                </div>

                                <Button
                                    v-if="props.can.create_item"
                                    type="button"
                                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] lg:w-auto"
                                    @click="openCreateItemDialog"
                                >
                                    <Plus class="size-4" aria-hidden="true" />
                                    <span>Tambah Barang</span>
                                </Button>
                            </div>
                        </form>
                    </template>

                    <template #empty-action>
                        <Button
                            v-if="hasItemSearch"
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            @click="resetItemSearch"
                        >
                            Tampilkan Semua Barang
                        </Button>
                        <Button
                            v-else-if="props.can.create_item"
                            type="button"
                            class="min-h-11 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                            @click="openCreateItemDialog"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            <span>Tambah Barang</span>
                        </Button>
                    </template>

                    <template #cell-item="{ row }">
                        <div class="space-y-1">
                            <p class="font-semibold text-slate-900">
                                {{ row.name }}
                            </p>
                            <p
                                v-if="row.description"
                                class="text-xs leading-relaxed break-words text-slate-600"
                            >
                                {{ row.description }}
                            </p>
                        </div>
                    </template>

                    <template #cell-total_units="{ row }">
                        <span class="font-medium text-slate-900">
                            {{ row.total_units }} unit
                        </span>
                    </template>

                    <template #cell-condition="{ row }">
                        <StatusBadge
                            module="kondisi_barang"
                            :status="row.condition"
                        />
                    </template>

                    <template #cell-is_active="{ row }">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                            :class="
                                row.is_active
                                    ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                            "
                        >
                            {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </template>

                    <template #cell-active_loans_count="{ row }">
                        <span class="text-sm text-slate-700">
                            {{ row.active_loans_count }} peminjaman aktif
                        </span>
                    </template>

                    <template #cell-updated_at="{ row }">
                        <DateLabel
                            :value="row.updated_at"
                            show-time
                            class="text-xs text-slate-600"
                        />
                    </template>

                    <template #cell-actions="{ row }">
                        <Button
                            v-if="row.can.update"
                            type="button"
                            variant="outline"
                            class="min-h-11 gap-1.5 rounded-xl border-slate-200 px-3.5 text-slate-800"
                            @click="openEditItemDialog(row)"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            <span>Ubah</span>
                        </Button>
                        <span v-else class="text-slate-500">-</span>
                    </template>

                    <template #mobile-card="{ row }">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-1">
                                    <p
                                        class="text-base font-semibold break-words text-slate-900"
                                    >
                                        {{ row.name }}
                                    </p>
                                    <p
                                        v-if="row.description"
                                        class="text-xs leading-relaxed break-words text-slate-600"
                                    >
                                        {{ row.description }}
                                    </p>
                                </div>

                                <span
                                    class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                    :class="
                                        row.is_active
                                            ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                            : 'border-slate-200 bg-slate-100 text-slate-700'
                                    "
                                >
                                    {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <dl
                                class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-600">Total Unit</dt>
                                    <dd
                                        class="font-medium text-slate-900 tabular-nums"
                                    >
                                        {{ row.total_units }} unit
                                    </dd>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-600">Kondisi</dt>
                                    <dd>
                                        <StatusBadge
                                            module="kondisi_barang"
                                            :status="row.condition"
                                        />
                                    </dd>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-600">
                                        Peminjaman Aktif
                                    </dt>
                                    <dd
                                        class="font-medium text-slate-900 tabular-nums"
                                    >
                                        {{ row.active_loans_count }} peminjaman
                                        aktif
                                    </dd>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-600">Diperbarui</dt>
                                    <dd class="text-slate-700">
                                        <DateLabel
                                            :value="row.updated_at"
                                            show-time
                                        />
                                    </dd>
                                </div>
                            </dl>

                            <div
                                v-if="row.can.update"
                                class="border-t border-slate-100 pt-3"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 text-slate-800"
                                    @click="openEditItemDialog(row)"
                                >
                                    <Pencil class="size-4" aria-hidden="true" />
                                    <span>Ubah</span>
                                </Button>
                            </div>
                        </div>
                    </template>
                </DataTable>
            </TabsContent>
        </Tabs>

        <ConfirmDialog
            :open="pendingAction !== null"
            :title="pendingActionMeta?.title ?? ''"
            :description="pendingActionMeta?.description"
            :confirm-label="pendingActionMeta?.confirmLabel ?? 'Konfirmasi'"
            cancel-label="Batal"
            :variant="pendingActionMeta?.variant ?? 'default'"
            :processing="actionProcessing"
            @update:open="handleSimpleActionOpenChange"
            @confirm="confirmSimpleAction"
        />

        <ConfirmDialog
            :open="rejectTarget !== null"
            title="Tolak Pengajuan Peminjaman?"
            :description="rejectDescription"
            confirm-label="Tolak Pengajuan"
            cancel-label="Batal"
            variant="destructive"
            :require-reason="true"
            reason-label="Alasan Penolakan"
            reason-placeholder="Tuliskan alasan penolakan minimal 3 karakter..."
            :reason-error="rejectReasonError"
            :processing="rejectProcessing"
            @update:open="handleRejectDialogOpenChange"
            @confirm="confirmRejectLoan"
        />

        <Dialog
            :open="returnTarget !== null"
            @update:open="handleReturnDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <form
                    class="grid gap-4"
                    novalidate
                    @submit.prevent="submitReturnLoan"
                >
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            Tandai Barang Dikembalikan
                        </DialogTitle>
                        <DialogDescription
                            v-if="returnTarget"
                            class="text-slate-600"
                        >
                            Catat kondisi pengembalian untuk
                            {{ returnTarget.item_name }}
                            ({{ returnTarget.quantity }} unit) dari
                            {{ returnTarget.borrower.head_name }}.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="return_condition"
                        label="Kondisi Barang Saat Dikembalikan"
                        :error="returnErrors.return_condition"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="returnForm.return_condition"
                                :disabled="returnForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full rounded-xl bg-white sm:min-h-11"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih kondisi barang"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="condition in props.conditions"
                                        :key="condition"
                                        :value="condition"
                                    >
                                        {{ conditionLabel(condition) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="return_note"
                        label="Catatan Pengembalian (Opsional)"
                        :error="returnErrors.return_note"
                        hint="Maksimal 500 karakter."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="returnForm.return_note"
                                name="return_note"
                                rows="3"
                                maxlength="500"
                                placeholder="Tuliskan catatan kondisi atau kelengkapan barang..."
                                class="rounded-xl"
                                :disabled="returnForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <Label
                                for="update_item_condition"
                                class="cursor-pointer text-sm font-medium text-slate-900"
                            >
                                Perbarui kondisi master barang sesuai kondisi
                                pengembalian
                            </Label>
                            <p class="text-xs text-slate-600">
                                Aktifkan jika kondisi barang di katalog ikut
                                berubah setelah dikembalikan.
                            </p>
                        </div>

                        <Switch
                            id="update_item_condition"
                            v-model="returnForm.update_item_condition"
                            :disabled="returnForm.processing"
                        />
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="returnForm.processing"
                            @click="handleReturnDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="returnForm.processing"
                        >
                            <Spinner v-if="returnForm.processing" />
                            <span>Simpan Pengembalian</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="itemDialogOpen"
            @update:open="handleItemDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <form
                    class="grid gap-4"
                    novalidate
                    @submit.prevent="submitItemForm"
                >
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditingItem
                                    ? 'Ubah Data Barang Inventaris'
                                    : 'Tambah Barang Inventaris'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isEditingItem
                                    ? 'Perbarui detail, jumlah unit, kondisi, atau status aktif barang.'
                                    : 'Barang aktif akan langsung muncul di katalog inventaris warga.'
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="name"
                        label="Nama Barang"
                        :error="itemErrors.name"
                        hint="Minimal 2 karakter, maksimal 150 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="itemForm.name"
                                name="name"
                                type="text"
                                maxlength="150"
                                placeholder="Contoh: Tenda Lipat 3x3 Meter"
                                class="min-h-11 rounded-xl sm:min-h-11"
                                :disabled="itemForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="description"
                        label="Deskripsi (Opsional)"
                        :error="itemErrors.description"
                        hint="Maksimal 1000 karakter."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="itemForm.description"
                                name="description"
                                rows="3"
                                maxlength="1000"
                                placeholder="Keterangan ukuran, kelengkapan, atau cara pengambilan..."
                                class="rounded-xl"
                                :disabled="itemForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="total_units"
                            label="Total Unit"
                            :error="itemErrors.total_units"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model.number="itemForm.total_units"
                                    name="total_units"
                                    type="number"
                                    min="1"
                                    max="10000"
                                    step="1"
                                    class="min-h-11 rounded-xl sm:min-h-11"
                                    :disabled="itemForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="condition"
                            label="Kondisi Barang"
                            :error="itemErrors.condition"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    v-model="itemForm.condition"
                                    :disabled="itemForm.processing"
                                >
                                    <SelectTrigger
                                        :id="id"
                                        class="min-h-11 w-full rounded-xl bg-white sm:min-h-11"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih kondisi"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="condition in props.conditions"
                                            :key="condition"
                                            :value="condition"
                                        >
                                            {{ conditionLabel(condition) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <Label
                                for="is_active"
                                class="cursor-pointer text-sm font-medium text-slate-900"
                            >
                                Status Barang ({{
                                    itemForm.is_active ? 'Aktif' : 'Nonaktif'
                                }})
                            </Label>
                            <p class="text-xs text-slate-600">
                                Barang nonaktif disembunyikan dari katalog warga
                                dan tidak dapat diajukan peminjaman baru.
                            </p>
                        </div>

                        <Switch
                            id="is_active"
                            v-model="itemForm.is_active"
                            :disabled="itemForm.processing"
                        />
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="itemForm.processing"
                            @click="handleItemDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="itemForm.processing"
                        >
                            <Spinner v-if="itemForm.processing" />
                            <span>
                                {{
                                    isEditingItem
                                        ? 'Simpan Perubahan'
                                        : 'Tambah Barang'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
