<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import {
    AlertCircle,
    Check,
    Clock,
    Pencil,
    Plus,
    Trash2,
    Wallet,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import {
    ConfirmDialog,
    DateLabel,
    EmptyState,
    FormField,
    Money,
    MoneyInput,
    MonthLabel,
    StatusBadge,
} from '@/components/shared';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { formatMonthLabel, formatRupiah } from '@/lib/format';
import {
    store as storeDuesType,
    update as updateDuesType,
} from '@/routes/pengurus/iuran/jenis';
import {
    approve as approveDuesRate,
    destroy as destroyDuesRate,
    reject as rejectDuesRate,
    store as storeDuesRate,
    update as updateDuesRate,
} from '@/routes/pengurus/iuran/tarif';
import type {
    DuesRateItem,
    DuesTypeRow,
    PengurusIuranJenisProps,
} from '@/types/pages/Keuangan';

interface RateTarget {
    type: DuesTypeRow;
    rate: DuesRateItem;
}

const props = defineProps<PengurusIuranJenisProps>();

const [DefineRateDecision, ReuseRateDecision] = createReusableTemplate<{
    rate: DuesRateItem;
}>();

const [DefineRateActions, ReuseRateActions] = createReusableTemplate<{
    type: DuesTypeRow;
    rate: DuesRateItem;
    stacked?: boolean;
}>();

const actionError = ref<string | null>(null);

function hasRateActions(rate: DuesRateItem): boolean {
    return (
        rate.can.update ||
        rate.can.delete ||
        rate.can.approve ||
        rate.can.reject
    );
}

const isAnyActionBusy = computed(
    () =>
        createTypeForm.processing ||
        editTypeForm.processing ||
        proposeRateForm.processing ||
        editRateForm.processing ||
        deleteRateProcessing.value ||
        approveRateProcessing.value ||
        rejectRateProcessing.value,
);

const createTypeDialogOpen = ref(false);
const createTypeForm = useForm<{
    name: string;
    description: string;
    is_active: boolean;
}>({
    name: '',
    description: '',
    is_active: true,
});

function openCreateTypeDialog(): void {
    actionError.value = null;
    createTypeForm.clearErrors();
    createTypeForm.reset();
    createTypeForm.is_active = true;
    createTypeDialogOpen.value = true;
}

function handleCreateTypeDialogOpenChange(nextOpen: boolean): void {
    if (createTypeForm.processing && !nextOpen) {
        return;
    }

    createTypeDialogOpen.value = nextOpen;

    if (!nextOpen) {
        createTypeForm.clearErrors();
    }
}

function submitCreateType(): void {
    if (createTypeForm.processing) {
        return;
    }

    actionError.value = null;
    createTypeForm.post(storeDuesType().url, {
        preserveScroll: true,
        onSuccess: () => {
            createTypeDialogOpen.value = false;
            createTypeForm.reset();
            createTypeForm.is_active = true;
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const editingType = ref<DuesTypeRow | null>(null);
const editTypeForm = useForm<{
    name: string;
    description: string;
    is_active: boolean;
}>({
    name: '',
    description: '',
    is_active: true,
});

function openEditTypeDialog(type: DuesTypeRow): void {
    if (!type.can.update) {
        return;
    }

    actionError.value = null;
    editTypeForm.clearErrors();
    editTypeForm.name = type.name;
    editTypeForm.description = type.description ?? '';
    editTypeForm.is_active = type.is_active;
    editingType.value = type;
}

function handleEditTypeDialogOpenChange(nextOpen: boolean): void {
    if (editTypeForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        editingType.value = null;
        editTypeForm.clearErrors();
    }
}

function submitEditType(): void {
    if (!editingType.value || editTypeForm.processing) {
        return;
    }

    actionError.value = null;
    editTypeForm.put(updateDuesType(editingType.value.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            editingType.value = null;
            editTypeForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const proposeRateDialogOpen = ref(false);
const proposeRateForm = useForm<{
    dues_type_public_id: string;
    amount: number | null;
    effective_from: string;
}>({
    dues_type_public_id: '',
    amount: null,
    effective_from: props.current_month,
});

function openProposeRateDialog(preselectedTypePublicId?: string): void {
    if (!props.can.propose_rate) {
        return;
    }

    actionError.value = null;
    proposeRateForm.clearErrors();
    proposeRateForm.dues_type_public_id = preselectedTypePublicId ?? '';
    proposeRateForm.amount = null;
    proposeRateForm.effective_from = props.current_month;
    proposeRateDialogOpen.value = true;
}

function handleProposeRateDialogOpenChange(nextOpen: boolean): void {
    if (proposeRateForm.processing && !nextOpen) {
        return;
    }

    proposeRateDialogOpen.value = nextOpen;

    if (!nextOpen) {
        proposeRateForm.clearErrors();
    }
}

function handleProposeDuesTypeChange(value: unknown): void {
    if (typeof value === 'string') {
        proposeRateForm.dues_type_public_id = value;
    }
}

function submitProposeRate(): void {
    if (proposeRateForm.processing) {
        return;
    }

    actionError.value = null;
    proposeRateForm.post(storeDuesRate().url, {
        preserveScroll: true,
        onSuccess: () => {
            proposeRateDialogOpen.value = false;
            proposeRateForm.reset();
            proposeRateForm.effective_from = props.current_month;
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const editingRate = ref<RateTarget | null>(null);
const editRateStatusError = ref<string | null>(null);
const editRateForm = useForm<{
    amount: number | null;
    effective_from: string;
}>({
    amount: null,
    effective_from: '',
});

function openEditRateDialog(type: DuesTypeRow, rate: DuesRateItem): void {
    if (!rate.can.update) {
        return;
    }

    actionError.value = null;
    editRateStatusError.value = null;
    editRateForm.clearErrors();
    editRateForm.amount = rate.amount;
    editRateForm.effective_from = rate.effective_from;
    editingRate.value = { type, rate };
}

function handleEditRateDialogOpenChange(nextOpen: boolean): void {
    if (editRateForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        editingRate.value = null;
        editRateStatusError.value = null;
        editRateForm.clearErrors();
    }
}

function submitEditRate(): void {
    if (!editingRate.value || editRateForm.processing) {
        return;
    }

    actionError.value = null;
    editRateStatusError.value = null;

    editRateForm.put(updateDuesRate(editingRate.value.rate.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            editingRate.value = null;
            editRateStatusError.value = null;
            editRateForm.reset();
        },
        onError: (errors) => {
            if (errors.status) {
                editRateStatusError.value = errors.status;
            }

            void nextTick(() => focusFirstError(errors));
        },
    });
}

const deleteRateTarget = ref<RateTarget | null>(null);
const deleteRateProcessing = ref(false);

const deleteRateDescription = computed(() => {
    if (!deleteRateTarget.value) {
        return '';
    }

    const { type, rate } = deleteRateTarget.value;

    return `Draf tarif ${type.name} sebesar ${formatRupiah(rate.amount)} mulai ${formatMonthLabel(rate.effective_from)} akan dihapus permanen.`;
});

function openDeleteRateConfirm(type: DuesTypeRow, rate: DuesRateItem): void {
    if (!rate.can.delete || isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    deleteRateTarget.value = { type, rate };
}

function handleDeleteRateOpenChange(nextOpen: boolean): void {
    if (deleteRateProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        deleteRateTarget.value = null;
    }
}

function confirmDeleteRate(): void {
    if (!deleteRateTarget.value || deleteRateProcessing.value) {
        return;
    }

    router.delete(destroyDuesRate(deleteRateTarget.value.rate.public_id).url, {
        preserveScroll: true,
        onStart: () => {
            deleteRateProcessing.value = true;
        },
        onFinish: () => {
            deleteRateProcessing.value = false;
        },
        onSuccess: () => {
            deleteRateTarget.value = null;
        },
        onError: (errors) => {
            deleteRateTarget.value = null;
            actionError.value =
                errors.status ?? 'Gagal menghapus draf tarif iuran.';
        },
    });
}

const approveRateTarget = ref<RateTarget | null>(null);
const approveRateProcessing = ref(false);

const approveRateDescription = computed(() => {
    if (!approveRateTarget.value) {
        return '';
    }

    const { type, rate } = approveRateTarget.value;

    return `Tarif ${type.name} sebesar ${formatRupiah(rate.amount)} per bulan akan resmi berlaku mulai ${formatMonthLabel(rate.effective_from)} dan tidak dapat diubah atau dihapus setelah disetujui.`;
});

function openApproveRateConfirm(type: DuesTypeRow, rate: DuesRateItem): void {
    if (!rate.can.approve || isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    approveRateTarget.value = { type, rate };
}

function handleApproveRateOpenChange(nextOpen: boolean): void {
    if (approveRateProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        approveRateTarget.value = null;
    }
}

function confirmApproveRate(): void {
    if (!approveRateTarget.value || approveRateProcessing.value) {
        return;
    }

    router.post(
        approveDuesRate(approveRateTarget.value.rate.public_id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                approveRateProcessing.value = true;
            },
            onFinish: () => {
                approveRateProcessing.value = false;
            },
            onSuccess: () => {
                approveRateTarget.value = null;
            },
            onError: (errors) => {
                approveRateTarget.value = null;
                actionError.value =
                    errors.effective_from ??
                    errors.status ??
                    errors.decision_note ??
                    'Gagal menyetujui usulan tarif iuran.';
            },
        },
    );
}

const rejectRateTarget = ref<RateTarget | null>(null);
const rejectRateProcessing = ref(false);
const rejectReasonError = ref<string | undefined>(undefined);

const rejectRateDescription = computed(() => {
    if (!rejectRateTarget.value) {
        return '';
    }

    const { type, rate } = rejectRateTarget.value;

    return `Usulan tarif ${type.name} sebesar ${formatRupiah(rate.amount)} mulai ${formatMonthLabel(rate.effective_from)} akan ditolak. Alasan penolakan wajib diisi agar Bendahara dapat menindaklanjuti.`;
});

function openRejectRateConfirm(type: DuesTypeRow, rate: DuesRateItem): void {
    if (!rate.can.reject || isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    rejectReasonError.value = undefined;
    rejectRateTarget.value = { type, rate };
}

function handleRejectRateOpenChange(nextOpen: boolean): void {
    if (rejectRateProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        rejectRateTarget.value = null;
        rejectReasonError.value = undefined;
    }
}

function confirmRejectRate({ reason }: { reason: string }): void {
    if (!rejectRateTarget.value || rejectRateProcessing.value) {
        return;
    }

    router.post(
        rejectDuesRate(rejectRateTarget.value.rate.public_id).url,
        { decision_note: reason },
        {
            preserveScroll: true,
            onStart: () => {
                rejectRateProcessing.value = true;
                rejectReasonError.value = undefined;
            },
            onFinish: () => {
                rejectRateProcessing.value = false;
            },
            onSuccess: () => {
                rejectRateTarget.value = null;
                rejectReasonError.value = undefined;
            },
            onError: (errors) => {
                if (errors.decision_note) {
                    rejectReasonError.value = errors.decision_note;

                    return;
                }

                rejectRateTarget.value = null;
                actionError.value =
                    errors.status ?? 'Gagal menolak usulan tarif iuran.';
            },
        },
    );
}
</script>

<template>
    <Head title="Jenis Iuran & Tarif" />

    <DefineRateDecision v-slot="{ rate }">
        <div
            v-if="
                rate.approved_by_name || rate.approved_at || rate.decision_note
            "
            class="space-y-1 text-xs leading-relaxed text-slate-700"
        >
            <p v-if="rate.approved_by_name || rate.approved_at">
                <span class="font-medium text-slate-900">
                    {{ rate.approved_by_name ?? '-' }}
                </span>
                <template v-if="rate.approved_at">
                    (<DateLabel :value="rate.approved_at" />)
                </template>
            </p>
            <p
                v-if="rate.decision_note"
                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 break-words text-slate-700"
            >
                {{ rate.decision_note }}
            </p>
        </div>
        <span v-else class="text-xs text-slate-600">
            Menunggu keputusan Ketua RT
        </span>
    </DefineRateDecision>

    <DefineRateActions v-slot="{ type, rate, stacked }">
        <div
            v-if="hasRateActions(rate)"
            class="flex flex-wrap items-center gap-2"
            :class="
                stacked ? 'flex-col items-stretch sm:flex-row' : 'justify-end'
            "
        >
            <Button
                v-if="rate.can.update"
                type="button"
                variant="outline"
                class="min-h-11 gap-1.5 rounded-xl border-slate-200 bg-white text-slate-800 hover:bg-slate-50"
                :class="stacked ? 'w-full sm:w-auto sm:flex-1' : ''"
                :disabled="isAnyActionBusy"
                @click="openEditRateDialog(type, rate)"
            >
                <Pencil class="size-4" aria-hidden="true" />
                <span>Ubah Draf</span>
            </Button>

            <Button
                v-if="rate.can.delete"
                type="button"
                variant="destructive"
                class="min-h-11 gap-1.5 rounded-xl bg-[#DC2626] text-white hover:bg-red-700"
                :class="stacked ? 'w-full sm:w-auto sm:flex-1' : ''"
                :disabled="isAnyActionBusy"
                @click="openDeleteRateConfirm(type, rate)"
            >
                <Trash2 class="size-4" aria-hidden="true" />
                <span>Hapus Draf</span>
            </Button>

            <Button
                v-if="rate.can.approve"
                type="button"
                class="min-h-11 gap-1.5 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                :class="stacked ? 'w-full sm:w-auto sm:flex-1' : ''"
                :disabled="isAnyActionBusy"
                @click="openApproveRateConfirm(type, rate)"
            >
                <Check class="size-4" aria-hidden="true" />
                <span>Setujui</span>
            </Button>

            <Button
                v-if="rate.can.reject"
                type="button"
                variant="destructive"
                class="min-h-11 gap-1.5 rounded-xl bg-[#DC2626] text-white hover:bg-red-700"
                :class="stacked ? 'w-full sm:w-auto sm:flex-1' : ''"
                :disabled="isAnyActionBusy"
                @click="openRejectRateConfirm(type, rate)"
            >
                <X class="size-4" aria-hidden="true" />
                <span>Tolak</span>
            </Button>
        </div>
        <span v-else class="text-xs text-slate-600">-</span>
    </DefineRateActions>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="min-w-0 space-y-1.5">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Jenis Iuran &amp; Tarif
                </h1>
                <p class="text-sm leading-relaxed text-slate-600">
                    Daftar jenis iuran (pos kas) dan riwayat tarif bulanan per
                    KK. Bulan berjalan:
                    <MonthLabel
                        :value="props.current_month"
                        class="font-semibold text-slate-900"
                    />.
                </p>
            </div>

            <div
                v-if="
                    props.can.create_type ||
                    (props.can.propose_rate && props.dues_types.length > 0)
                "
                class="flex flex-col gap-2 sm:shrink-0 sm:flex-row sm:flex-wrap sm:items-center"
            >
                <Button
                    v-if="props.can.propose_rate && props.dues_types.length > 0"
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 sm:w-auto"
                    @click="openProposeRateDialog()"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Ajukan Tarif Baru</span>
                </Button>

                <Button
                    v-if="props.can.create_type"
                    type="button"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openCreateTypeDialog"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Tambah Jenis Iuran</span>
                </Button>
            </div>
        </header>

        <Alert
            v-if="props.pending_rates_total > 0"
            class="rounded-2xl border-amber-200 bg-amber-50 text-amber-900"
        >
            <Clock class="size-4 text-amber-800" aria-hidden="true" />
            <AlertDescription class="font-medium text-amber-900">
                {{ props.pending_rates_total }} usulan tarif menunggu
                persetujuan Ketua RT
            </AlertDescription>
        </Alert>

        <Alert
            v-if="actionError"
            variant="destructive"
            role="alert"
            class="rounded-2xl border-red-200 bg-red-50 text-red-900"
        >
            <AlertCircle class="size-4 text-red-700" aria-hidden="true" />
            <AlertDescription
                class="flex flex-col gap-2 text-red-900 sm:flex-row sm:items-center sm:justify-between"
            >
                <span>{{ actionError }}</span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="min-h-11 self-start rounded-xl border-red-200 bg-white text-red-700 hover:bg-red-100 sm:self-auto"
                    @click="actionError = null"
                >
                    Tutup
                </Button>
            </AlertDescription>
        </Alert>

        <EmptyState
            v-if="props.dues_types.length === 0"
            :icon="Wallet"
            title="Belum ada jenis iuran"
            :description="
                props.can.create_type
                    ? 'Tambahkan jenis iuran pertama untuk mulai mencatat tarif bulanan dan kas warga.'
                    : 'Belum ada jenis iuran yang ditambahkan oleh Bendahara.'
            "
        >
            <template v-if="props.can.create_type" #action>
                <Button
                    type="button"
                    class="min-h-11 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                    @click="openCreateTypeDialog"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Tambah Jenis Iuran</span>
                </Button>
            </template>
        </EmptyState>

        <div v-else class="space-y-5">
            <section
                v-for="type in props.dues_types"
                :key="type.public_id"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white"
            >
                <div
                    class="flex flex-col gap-4 border-b border-slate-200 p-4 sm:p-6 lg:flex-row lg:items-start lg:justify-between"
                >
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="text-base font-semibold break-words text-slate-900 sm:text-lg"
                            >
                                {{ type.name }}
                            </h2>

                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                :class="
                                    type.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ type.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>

                            <span
                                v-if="type.pending_rates_count > 0"
                                class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                            >
                                {{ type.pending_rates_count }} usulan menunggu
                            </span>
                        </div>

                        <p
                            v-if="type.description"
                            class="text-sm leading-relaxed break-words text-slate-600"
                        >
                            {{ type.description }}
                        </p>
                    </div>

                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center lg:shrink-0 lg:flex-col lg:items-end"
                    >
                        <div
                            class="w-full rounded-xl border px-3.5 py-2.5 sm:w-auto"
                            :class="
                                type.current_rate
                                    ? 'border-emerald-200 bg-emerald-50/70'
                                    : 'border-slate-200 bg-slate-50'
                            "
                        >
                            <p class="text-xs font-medium text-slate-600">
                                Tarif berlaku saat ini
                            </p>
                            <p
                                v-if="type.current_rate"
                                class="mt-0.5 text-sm font-medium text-slate-900"
                            >
                                <Money
                                    :amount="type.current_rate.amount"
                                    class="text-base font-bold text-[#047857]"
                                />
                                <span class="text-slate-700">
                                    berlaku sejak
                                    <MonthLabel
                                        :value="
                                            type.current_rate.effective_from
                                        "
                                    />
                                </span>
                            </p>
                            <p
                                v-else
                                class="mt-0.5 text-sm font-medium text-slate-700"
                            >
                                Belum ada tarif berlaku
                            </p>
                        </div>

                        <div
                            v-if="type.can.update || props.can.propose_rate"
                            class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center"
                        >
                            <Button
                                v-if="type.can.update"
                                type="button"
                                variant="outline"
                                class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 bg-white text-slate-800 hover:bg-slate-50 sm:w-auto"
                                @click="openEditTypeDialog(type)"
                            >
                                <Pencil class="size-4" aria-hidden="true" />
                                <span>Ubah Jenis</span>
                            </Button>

                            <Button
                                v-if="props.can.propose_rate"
                                type="button"
                                variant="outline"
                                class="min-h-11 w-full gap-1.5 rounded-xl border-emerald-200 bg-emerald-50 text-[#047857] hover:bg-emerald-100 hover:text-[#065F46] sm:w-auto"
                                @click="openProposeRateDialog(type.public_id)"
                            >
                                <Plus class="size-4" aria-hidden="true" />
                                <span>Ajukan Tarif</span>
                            </Button>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6">
                    <div
                        class="mb-3 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-sm font-semibold text-slate-900">
                            Riwayat &amp; Usulan Tarif
                        </h3>
                        <span class="text-xs text-slate-600 tabular-nums">
                            {{ type.rates.length }} catatan tarif
                        </span>
                    </div>

                    <div
                        v-if="type.rates.length === 0"
                        class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-sm text-slate-600"
                    >
                        Belum ada usulan atau riwayat tarif untuk jenis iuran
                        ini.
                    </div>

                    <template v-else>
                        <div class="space-y-3 md:hidden">
                            <article
                                v-for="rate in type.rates"
                                :key="rate.public_id"
                                class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                            >
                                <div
                                    class="flex flex-wrap items-start justify-between gap-2"
                                >
                                    <div class="min-w-0 space-y-0.5">
                                        <Money
                                            :amount="rate.amount"
                                            class="text-base font-bold text-slate-900"
                                        />
                                        <p class="text-xs text-slate-700">
                                            Berlaku mulai
                                            <MonthLabel
                                                :value="rate.effective_from"
                                                class="font-medium text-slate-900"
                                            />
                                        </p>
                                    </div>
                                    <StatusBadge
                                        module="tarif"
                                        :status="rate.status"
                                    />
                                </div>

                                <dl
                                    class="space-y-2 border-t border-slate-200 pt-3 text-xs"
                                >
                                    <div class="space-y-0.5">
                                        <dt class="font-medium text-slate-600">
                                            Pengusul
                                        </dt>
                                        <dd class="break-words text-slate-900">
                                            Diajukan oleh
                                            {{ rate.proposed_by_name }}
                                            <template v-if="rate.created_at">
                                                (<DateLabel
                                                    :value="rate.created_at"
                                                />)
                                            </template>
                                        </dd>
                                    </div>

                                    <div class="space-y-1">
                                        <dt class="font-medium text-slate-600">
                                            Keputusan
                                        </dt>
                                        <dd>
                                            <ReuseRateDecision :rate="rate" />
                                        </dd>
                                    </div>
                                </dl>

                                <div
                                    v-if="hasRateActions(rate)"
                                    class="border-t border-slate-200 pt-3"
                                >
                                    <ReuseRateActions
                                        :type="type"
                                        :rate="rate"
                                        :stacked="true"
                                    />
                                </div>
                            </article>
                        </div>

                        <div
                            class="hidden overflow-hidden rounded-xl border border-slate-200 md:block"
                        >
                            <Table>
                                <TableHeader class="bg-slate-50">
                                    <TableRow class="hover:bg-slate-50">
                                        <TableHead>Nominal</TableHead>
                                        <TableHead>Berlaku Mulai</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Pengusul</TableHead>
                                        <TableHead>Keputusan</TableHead>
                                        <TableHead class="text-right">
                                            Aksi
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="rate in type.rates"
                                        :key="rate.public_id"
                                    >
                                        <TableCell
                                            class="font-semibold whitespace-nowrap text-slate-900"
                                        >
                                            <Money :amount="rate.amount" />
                                        </TableCell>
                                        <TableCell
                                            class="whitespace-nowrap text-slate-800"
                                        >
                                            <MonthLabel
                                                :value="rate.effective_from"
                                            />
                                        </TableCell>
                                        <TableCell class="whitespace-nowrap">
                                            <StatusBadge
                                                module="tarif"
                                                :status="rate.status"
                                            />
                                        </TableCell>
                                        <TableCell
                                            class="text-xs leading-relaxed text-slate-700"
                                        >
                                            <p
                                                class="font-medium text-slate-900"
                                            >
                                                Diajukan oleh
                                                {{ rate.proposed_by_name }}
                                            </p>
                                            <p
                                                v-if="rate.created_at"
                                                class="text-slate-600"
                                            >
                                                <DateLabel
                                                    :value="rate.created_at"
                                                />
                                            </p>
                                        </TableCell>
                                        <TableCell class="max-w-xs">
                                            <ReuseRateDecision :rate="rate" />
                                        </TableCell>
                                        <TableCell class="text-right">
                                            <ReuseRateActions
                                                :type="type"
                                                :rate="rate"
                                            />
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <Dialog
            :open="createTypeDialogOpen"
            @update:open="handleCreateTypeDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitCreateType">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            Tambah Jenis Iuran
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Jenis iuran baru otomatis menjadi pos kas tersendiri
                            di buku kas RT.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="create-type-name"
                        label="Nama Jenis Iuran"
                        :error="createTypeForm.errors.name"
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Input
                                :id="id"
                                v-model="createTypeForm.name"
                                name="name"
                                type="text"
                                maxlength="120"
                                placeholder="Contoh: Iuran Kebersihan"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="createTypeForm.processing"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="create-type-description"
                        label="Keterangan"
                        :error="createTypeForm.errors.description"
                        hint="Opsional, maksimal 1000 karakter."
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Textarea
                                :id="id"
                                v-model="createTypeForm.description"
                                name="description"
                                rows="3"
                                maxlength="1000"
                                placeholder="Contoh: Biaya pengangkutan sampah rumah tangga bulanan."
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="createTypeForm.processing"
                            />
                        </template>
                    </FormField>

                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3"
                    >
                        <Label
                            for="create-type-active"
                            class="flex-1 cursor-pointer text-sm font-medium text-slate-900"
                        >
                            Status Jenis Iuran ({{
                                createTypeForm.is_active ? 'Aktif' : 'Nonaktif'
                            }})
                        </Label>
                        <Switch
                            id="create-type-active"
                            v-model="createTypeForm.is_active"
                            :disabled="createTypeForm.processing"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="createTypeForm.processing"
                            @click="handleCreateTypeDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="createTypeForm.processing"
                        >
                            <Spinner v-if="createTypeForm.processing" />
                            <span>Simpan Jenis Iuran</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="editingType !== null"
            @update:open="handleEditTypeDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitEditType">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            Ubah Jenis Iuran
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Perbarui nama, keterangan, atau status aktif jenis
                            iuran tanpa menghapus riwayat pembayaran.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="edit-type-name"
                        label="Nama Jenis Iuran"
                        :error="editTypeForm.errors.name"
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Input
                                :id="id"
                                v-model="editTypeForm.name"
                                name="name"
                                type="text"
                                maxlength="120"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="editTypeForm.processing"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="edit-type-description"
                        label="Keterangan"
                        :error="editTypeForm.errors.description"
                        hint="Opsional, maksimal 1000 karakter."
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Textarea
                                :id="id"
                                v-model="editTypeForm.description"
                                name="description"
                                rows="3"
                                maxlength="1000"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="editTypeForm.processing"
                            />
                        </template>
                    </FormField>

                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3"
                    >
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <Label
                                for="edit-type-active"
                                class="cursor-pointer text-sm font-medium text-slate-900"
                            >
                                Status Jenis Iuran ({{
                                    editTypeForm.is_active
                                        ? 'Aktif'
                                        : 'Nonaktif'
                                }})
                            </Label>
                            <p class="text-xs text-slate-600">
                                Jenis nonaktif tidak ditagihkan untuk bulan
                                baru, tetapi riwayat lama tetap tersimpan.
                            </p>
                        </div>
                        <Switch
                            id="edit-type-active"
                            v-model="editTypeForm.is_active"
                            :disabled="editTypeForm.processing"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="editTypeForm.processing"
                            @click="handleEditTypeDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="editTypeForm.processing"
                        >
                            <Spinner v-if="editTypeForm.processing" />
                            <span>Simpan Perubahan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="proposeRateDialogOpen"
            @update:open="handleProposeRateDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitProposeRate">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            Ajukan Tarif Baru
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Usulan tarif berstatus Draf dan baru berlaku resmi
                            setelah disetujui oleh Ketua RT.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="dues_type_public_id"
                        label="Jenis Iuran"
                        :error="proposeRateForm.errors.dues_type_public_id"
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Select
                                :model-value="
                                    proposeRateForm.dues_type_public_id
                                "
                                :disabled="proposeRateForm.processing"
                                @update:model-value="
                                    handleProposeDuesTypeChange
                                "
                            >
                                <SelectTrigger
                                    :id="id"
                                    :aria-describedby="ariaDescribedby"
                                    :aria-invalid="ariaInvalid"
                                    class="min-h-11 w-full bg-white"
                                >
                                    <SelectValue
                                        placeholder="Pilih jenis iuran"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="item in props.dues_types"
                                        :key="item.public_id"
                                        :value="item.public_id"
                                    >
                                        {{ item.name
                                        }}{{
                                            item.is_active ? '' : ' (Nonaktif)'
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="propose-rate-amount"
                        label="Nominal Tarif per Bulan"
                        :error="proposeRateForm.errors.amount"
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <MoneyInput
                                :id="id"
                                v-model="proposeRateForm.amount"
                                name="amount"
                                :min="1"
                                placeholder="25.000"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="proposeRateForm.processing"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="propose-rate-effective-from"
                        label="Berlaku Mulai Bulan"
                        :error="proposeRateForm.errors.effective_from"
                        hint="Pilih bulan mulai berlaku (format YYYY-MM)."
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Input
                                :id="id"
                                v-model="proposeRateForm.effective_from"
                                name="effective_from"
                                type="month"
                                placeholder="YYYY-MM"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="proposeRateForm.processing"
                                class="min-h-11"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="proposeRateForm.processing"
                            @click="handleProposeRateDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="proposeRateForm.processing"
                        >
                            <Spinner v-if="proposeRateForm.processing" />
                            <span>Ajukan Draf Tarif</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="editingRate !== null"
            @update:open="handleEditRateDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitEditRate">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            Ubah Draf Tarif
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            <template v-if="editingRate">
                                Perbarui nominal atau bulan mulai berlaku untuk
                                draf tarif {{ editingRate.type.name }}.
                            </template>
                        </DialogDescription>
                    </DialogHeader>

                    <Alert
                        v-if="editRateStatusError"
                        variant="destructive"
                        role="alert"
                        class="rounded-xl border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle
                            class="size-4 text-red-700"
                            aria-hidden="true"
                        />
                        <AlertDescription class="text-red-900">
                            {{ editRateStatusError }}
                        </AlertDescription>
                    </Alert>

                    <FormField
                        id="edit-rate-amount"
                        label="Nominal Tarif per Bulan"
                        :error="editRateForm.errors.amount"
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <MoneyInput
                                :id="id"
                                v-model="editRateForm.amount"
                                name="amount"
                                :min="1"
                                placeholder="25.000"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="editRateForm.processing"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="edit-rate-effective-from"
                        label="Berlaku Mulai Bulan"
                        :error="editRateForm.errors.effective_from"
                        hint="Pilih bulan mulai berlaku (format YYYY-MM)."
                        required
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Input
                                :id="id"
                                v-model="editRateForm.effective_from"
                                name="effective_from"
                                type="month"
                                placeholder="YYYY-MM"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                :disabled="editRateForm.processing"
                                class="min-h-11"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="editRateForm.processing"
                            @click="handleEditRateDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="editRateForm.processing"
                        >
                            <Spinner v-if="editRateForm.processing" />
                            <span>Simpan Draf</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleteRateTarget !== null"
            title="Hapus Draf Tarif?"
            :description="deleteRateDescription"
            confirm-label="Hapus Draf"
            cancel-label="Batal"
            variant="destructive"
            :processing="deleteRateProcessing"
            @update:open="handleDeleteRateOpenChange"
            @confirm="confirmDeleteRate"
        />

        <ConfirmDialog
            :open="approveRateTarget !== null"
            title="Setujui Tarif Iuran?"
            :description="approveRateDescription"
            confirm-label="Setujui Tarif"
            cancel-label="Batal"
            :processing="approveRateProcessing"
            @update:open="handleApproveRateOpenChange"
            @confirm="confirmApproveRate"
        />

        <ConfirmDialog
            :open="rejectRateTarget !== null"
            title="Tolak Usulan Tarif?"
            :description="rejectRateDescription"
            confirm-label="Tolak Tarif"
            cancel-label="Batal"
            variant="destructive"
            :require-reason="true"
            reason-label="Alasan Penolakan"
            reason-placeholder="Tuliskan alasan penolakan usulan tarif..."
            :reason-error="rejectReasonError"
            :processing="rejectRateProcessing"
            @update:open="handleRejectRateOpenChange"
            @confirm="confirmRejectRate"
        />
    </div>
</template>
