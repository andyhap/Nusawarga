<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import { AlertCircle, Check, RotateCcw, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    StatusBadge,
} from '@/components/shared';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { changeFieldLabel, formatChangeFieldValue } from '@/lib/warga-labels';
import { show as kkShow } from '@/routes/pengurus/kk';
import {
    decide as decideChangeRequest,
    index as changeRequestsIndex,
} from '@/routes/pengurus/perubahan';
import type {
    DataChangeRequestStatus,
    PengurusDataChangeRequestRow,
    PengurusPerubahanIndexProps,
} from '@/types/pages/Warga';
import type { DataTableColumn } from '@/types/shared';

type StatusFilter = 'semua' | DataChangeRequestStatus;

interface ChangeComparisonEntry {
    field: string;
    label: string;
    oldValue: string;
    newValue: string;
}

const FILTER_OPTIONS: readonly { value: StatusFilter; label: string }[] = [
    { value: 'menunggu', label: 'Menunggu' },
    { value: 'disetujui', label: 'Disetujui' },
    { value: 'ditolak', label: 'Ditolak' },
    { value: 'semua', label: 'Semua Status' },
];

const COLUMNS: DataTableColumn[] = [
    {
        key: 'request',
        label: 'KK & Pengaju',
        class: 'w-[28%] align-top whitespace-normal',
    },
    {
        key: 'changes',
        label: 'Perbandingan Perubahan',
        class: 'w-[42%] align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status',
        class: 'w-[16%] align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'w-[14%] align-top whitespace-nowrap',
    },
];

const props = defineProps<PengurusPerubahanIndexProps>();

const [DefineChangeComparison, ReuseChangeComparison] = createReusableTemplate<{
    row: PengurusDataChangeRequestRow;
}>();

const [DefineOwnHouseholdNotice, ReuseOwnHouseholdNotice] =
    createReusableTemplate<{
        row: PengurusDataChangeRequestRow;
    }>();

const [DefineDecisionActions, ReuseDecisionActions] = createReusableTemplate<{
    row: PengurusDataChangeRequestRow;
    stacked?: boolean;
}>();

const isFiltering = ref(false);
const approveTarget = ref<PengurusDataChangeRequestRow | null>(null);
const rejectTarget = ref<PengurusDataChangeRequestRow | null>(null);
const actionError = ref<string | null>(null);

const decisionForm = useForm<{
    decision: 'disetujui' | 'ditolak';
    review_note: string | null;
}>({
    decision: 'disetujui',
    review_note: null,
});

const hasActiveFilter = computed(() => props.filters.status !== 'menunggu');

const emptyDescription = computed(() => {
    switch (props.filters.status) {
        case 'disetujui':
            return 'Belum ada pengajuan perubahan data yang berstatus disetujui.';
        case 'ditolak':
            return 'Belum ada pengajuan perubahan data yang berstatus ditolak.';
        case 'semua':
            return 'Pengajuan perubahan data yang dikirim warga melalui menu Keluarga Saya akan tampil di sini.';
        default:
            return 'Semua pengajuan perubahan data warga yang menunggu pemeriksaan akan tampil di sini.';
    }
});

const approveDescription = computed(() => {
    if (!approveTarget.value) {
        return '';
    }

    const headName = householdHeadLabel(approveTarget.value);

    if (approveTarget.value.scope === 'household') {
        return `Menyetujui pengajuan dari ${headName} akan langsung memperbarui data resmi Kartu Keluarga dalam sistem.`;
    }

    const memberName = approveTarget.value.resident_name ?? 'anggota ini';

    return `Menyetujui pengajuan untuk ${memberName} (KK ${headName}) akan langsung memperbarui data resmi anggota dalam sistem.`;
});

const rejectDescription = computed(() => {
    if (!rejectTarget.value) {
        return '';
    }

    const headName = householdHeadLabel(rejectTarget.value);

    if (rejectTarget.value.scope === 'household') {
        return `Pengajuan perubahan data KK ${headName} akan ditolak dan data resmi tidak berubah. Alasan penolakan akan ditampilkan kepada warga.`;
    }

    const memberName = rejectTarget.value.resident_name ?? 'anggota ini';

    return `Pengajuan perubahan data untuk ${memberName} (KK ${headName}) akan ditolak dan data resmi tidak berubah. Alasan penolakan akan ditampilkan kepada warga.`;
});

function householdHeadLabel(row: PengurusDataChangeRequestRow): string {
    return row.household_head_name ?? 'KK Tanpa Nama Kepala';
}

function scopeLabel(row: PengurusDataChangeRequestRow): string {
    return row.scope === 'household'
        ? 'Data KK'
        : `Anggota: ${row.resident_name ?? '-'}`;
}

function getChangeEntries(
    row: PengurusDataChangeRequestRow,
): ChangeComparisonEntry[] {
    return Object.entries(row.changes).map(([field, newVal]) => ({
        field,
        label: changeFieldLabel(field),
        oldValue: formatChangeFieldValue(field, row.current_values[field]),
        newValue: formatChangeFieldValue(field, newVal),
    }));
}

function applyStatusFilter(status: StatusFilter): void {
    if (status === props.filters.status) {
        return;
    }

    actionError.value = null;

    router.get(
        changeRequestsIndex().url,
        { status },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                isFiltering.value = true;
            },
            onFinish: () => {
                isFiltering.value = false;
            },
        },
    );
}

function handleStatusSelectChange(value: unknown): void {
    if (
        value === 'menunggu' ||
        value === 'disetujui' ||
        value === 'ditolak' ||
        value === 'semua'
    ) {
        applyStatusFilter(value);
    }
}

function openApproveDialog(row: PengurusDataChangeRequestRow): void {
    if (!row.can.decide || decisionForm.processing) {
        return;
    }

    actionError.value = null;
    decisionForm.clearErrors();
    approveTarget.value = row;
}

function handleApproveOpenChange(nextOpen: boolean): void {
    if (decisionForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        approveTarget.value = null;
        decisionForm.clearErrors();
    }
}

function confirmApprove({ reason }: { reason: string }): void {
    if (!approveTarget.value || decisionForm.processing) {
        return;
    }

    decisionForm.clearErrors();
    decisionForm.decision = 'disetujui';
    decisionForm.review_note = reason || null;
    decisionForm.post(
        decideChangeRequest({ changeRequest: approveTarget.value.public_id })
            .url,
        {
            preserveScroll: true,
            onSuccess: () => {
                approveTarget.value = null;
                decisionForm.reset();
            },
            onError: (errors) => {
                approveTarget.value = null;
                actionError.value =
                    errors.decision ??
                    errors.review_note ??
                    'Gagal menyetujui pengajuan perubahan data.';
            },
        },
    );
}

function openRejectDialog(row: PengurusDataChangeRequestRow): void {
    if (!row.can.decide || decisionForm.processing) {
        return;
    }

    actionError.value = null;
    decisionForm.clearErrors();
    rejectTarget.value = row;
}

function handleRejectOpenChange(nextOpen: boolean): void {
    if (decisionForm.processing && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        rejectTarget.value = null;
        decisionForm.clearErrors();
    }
}

function confirmReject({ reason }: { reason: string }): void {
    if (!rejectTarget.value || decisionForm.processing) {
        return;
    }

    decisionForm.clearErrors();
    decisionForm.decision = 'ditolak';
    decisionForm.review_note = reason;
    decisionForm.post(
        decideChangeRequest({ changeRequest: rejectTarget.value.public_id })
            .url,
        {
            preserveScroll: true,
            onSuccess: () => {
                rejectTarget.value = null;
                decisionForm.reset();
            },
            onError: (errors) => {
                if (!errors.review_note) {
                    rejectTarget.value = null;
                    actionError.value =
                        errors.decision ??
                        'Gagal menolak pengajuan perubahan data.';
                }
            },
        },
    );
}
</script>

<template>
    <Head title="Pengajuan Perubahan Data" />

    <DefineChangeComparison v-slot="{ row }">
        <div class="space-y-2.5">
            <ul class="space-y-2">
                <li
                    v-for="entry in getChangeEntries(row)"
                    :key="entry.field"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3"
                >
                    <p class="text-xs font-semibold break-words text-slate-900">
                        {{ entry.label }}
                    </p>
                    <div
                        class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
                    >
                        <div
                            class="min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-2"
                        >
                            <p class="text-[11px] font-medium text-slate-600">
                                Sebelum
                            </p>
                            <p
                                class="mt-0.5 text-xs leading-relaxed break-words text-slate-700"
                            >
                                {{ entry.oldValue }}
                            </p>
                        </div>
                        <div
                            class="min-w-0 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-2"
                        >
                            <p class="text-[11px] font-medium text-[#047857]">
                                Sesudah
                            </p>
                            <p
                                class="mt-0.5 text-xs leading-relaxed font-semibold break-words text-slate-900"
                            >
                                {{ entry.newValue }}
                            </p>
                        </div>
                    </div>
                </li>
            </ul>

            <div
                v-if="row.note"
                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-relaxed break-words text-slate-700"
            >
                <span class="font-semibold text-slate-900">Catatan warga:</span>
                {{ row.note }}
            </div>

            <div
                v-if="row.status !== 'menunggu'"
                class="rounded-xl border px-3 py-2 text-xs leading-relaxed"
                :class="
                    row.status === 'ditolak'
                        ? 'border-red-200 bg-red-50/70 text-red-900'
                        : 'border-emerald-200 bg-emerald-50/70 text-emerald-950'
                "
            >
                <p class="font-medium break-words">
                    {{ row.status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}
                    oleh
                    <span class="font-semibold">
                        {{ row.reviewed_by_username ?? '-' }}
                    </span>
                    <template v-if="row.reviewed_at">
                        pada <DateLabel :value="row.reviewed_at" show-time />
                    </template>
                </p>
                <p v-if="row.review_note" class="mt-1 break-words">
                    <span class="font-semibold">Catatan keputusan:</span>
                    {{ row.review_note }}
                </p>
            </div>
        </div>
    </DefineChangeComparison>

    <DefineOwnHouseholdNotice v-slot="{ row }">
        <p
            v-if="row.is_own_household"
            class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-relaxed break-words text-amber-900"
        >
            Pengajuan dari KK pengurus sendiri harus diputuskan pengurus lain.
        </p>
    </DefineOwnHouseholdNotice>

    <DefineDecisionActions v-slot="{ row, stacked }">
        <div
            v-if="row.can.decide"
            :class="
                stacked
                    ? 'flex flex-col gap-2'
                    : 'flex flex-col gap-2 sm:flex-row'
            "
        >
            <Button
                type="button"
                class="min-h-11 gap-1.5 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                :class="stacked ? 'w-full' : 'w-full sm:flex-1'"
                :disabled="decisionForm.processing"
                @click="openApproveDialog(row)"
            >
                <Check class="size-4" aria-hidden="true" />
                <span>Setujui</span>
            </Button>

            <Button
                type="button"
                variant="destructive"
                class="min-h-11 gap-1.5 rounded-xl bg-[#DC2626] text-white hover:bg-red-700 focus-visible:ring-red-600/40"
                :class="stacked ? 'w-full' : 'w-full sm:flex-1'"
                :disabled="decisionForm.processing"
                @click="openRejectDialog(row)"
            >
                <X class="size-4" aria-hidden="true" />
                <span>Tolak</span>
            </Button>
        </div>
    </DefineDecisionActions>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Pengajuan Perubahan Data
            </h1>
            <p class="text-sm text-slate-600">
                Periksa perbandingan nilai saat ini dan usulan perubahan data
                warga sebelum menyetujui atau menolak.
            </p>
        </header>

        <Alert
            v-if="actionError"
            variant="destructive"
            role="alert"
            class="rounded-2xl border-red-200 bg-red-50 text-red-900"
        >
            <AlertCircle class="size-4" aria-hidden="true" />
            <AlertDescription class="text-red-900">
                {{ actionError }}
            </AlertDescription>
        </Alert>

        <DataTable
            :items="props.requests"
            :columns="COLUMNS"
            row-key="public_id"
            empty-title="Belum ada pengajuan perubahan data"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="grid w-full gap-1.5 sm:w-64">
                        <Label
                            for="perubahan-status-filter"
                            class="text-sm font-medium text-slate-900"
                        >
                            Filter Status
                        </Label>
                        <Select
                            :model-value="props.filters.status"
                            :disabled="isFiltering"
                            @update:model-value="handleStatusSelectChange"
                        >
                            <SelectTrigger
                                id="perubahan-status-filter"
                                class="min-h-11 w-full rounded-xl bg-white"
                            >
                                <SelectValue
                                    placeholder="Pilih status pengajuan"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in FILTER_OPTIONS"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div
                        v-if="isFiltering || hasActiveFilter"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center"
                    >
                        <span
                            v-if="isFiltering"
                            role="status"
                            class="inline-flex items-center gap-2 text-xs font-medium text-slate-600"
                        >
                            <Spinner class="size-3.5" />
                            <span>Memuat antrian...</span>
                        </span>

                        <Button
                            v-if="hasActiveFilter"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                            :disabled="isFiltering"
                            @click="applyStatusFilter('menunggu')"
                        >
                            <RotateCcw class="size-4" aria-hidden="true" />
                            <span>Reset ke Menunggu</span>
                        </Button>
                    </div>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="hasActiveFilter"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 bg-white"
                    :disabled="isFiltering"
                    @click="applyStatusFilter('menunggu')"
                >
                    Lihat Antrian Menunggu
                </Button>
            </template>

            <template #cell-request="{ row }">
                <div class="min-w-0 space-y-2">
                    <div class="min-w-0">
                        <Link
                            :href="
                                kkShow({ household: row.household_public_id })
                                    .url
                            "
                            class="inline-flex min-h-11 max-w-full min-w-0 items-center rounded-lg py-1 font-semibold break-words text-[#047857] underline-offset-4 hover:text-[#065F46] hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            {{ householdHeadLabel(row) }}
                        </Link>
                        <p
                            class="text-xs leading-relaxed break-words text-slate-600"
                        >
                            {{ row.household_address }}
                        </p>
                    </div>

                    <div>
                        <span
                            class="inline-flex max-w-full items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium break-words text-slate-700"
                        >
                            {{ scopeLabel(row) }}
                        </span>
                    </div>

                    <div class="space-y-0.5 text-xs text-slate-600">
                        <p class="break-words">
                            Pengaju:
                            <span class="font-medium text-slate-800">
                                @{{ row.requested_by_username }}
                            </span>
                        </p>
                        <p>
                            <DateLabel :value="row.created_at" show-time />
                        </p>
                    </div>
                </div>
            </template>

            <template #cell-changes="{ row }">
                <ReuseChangeComparison :row="row" />
            </template>

            <template #cell-status="{ row }">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <StatusBadge
                            module="perubahan_data"
                            :status="row.status"
                        />
                        <span
                            v-if="row.is_own_household"
                            class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                        >
                            KK Sendiri
                        </span>
                    </div>

                    <ReuseOwnHouseholdNotice :row="row" />
                </div>
            </template>

            <template #cell-actions="{ row }">
                <ReuseDecisionActions
                    v-if="row.can.decide"
                    :row="row"
                    :stacked="true"
                />
                <span
                    v-else
                    class="block text-right text-xs whitespace-normal text-slate-600"
                >
                    {{
                        row.status === 'menunggu'
                            ? 'Diputuskan pengurus lain'
                            : 'Sudah diputuskan'
                    }}
                </span>
            </template>

            <template #mobile-card="{ row }">
                <div class="min-w-0 space-y-3">
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <Link
                                :href="
                                    kkShow({
                                        household: row.household_public_id,
                                    }).url
                                "
                                class="inline-flex min-h-11 max-w-full min-w-0 items-center rounded-lg py-1 text-sm font-semibold break-words text-[#047857] underline-offset-4 hover:text-[#065F46] hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            >
                                {{ householdHeadLabel(row) }}
                            </Link>
                            <p
                                class="text-xs leading-relaxed break-words text-slate-600"
                            >
                                {{ row.household_address }}
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-1.5 sm:shrink-0 sm:justify-end"
                        >
                            <StatusBadge
                                module="perubahan_data"
                                :status="row.status"
                            />
                            <span
                                v-if="row.is_own_household"
                                class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                            >
                                KK Sendiri
                            </span>
                        </div>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-1.5 border-t border-slate-100 pt-3 text-xs text-slate-600 sm:grid-cols-2"
                    >
                        <div class="min-w-0">
                            <dt class="font-medium text-slate-600">
                                Target Perubahan
                            </dt>
                            <dd
                                class="mt-0.5 font-semibold break-words text-slate-900"
                            >
                                {{ scopeLabel(row) }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="font-medium text-slate-600">
                                Diajukan Oleh
                            </dt>
                            <dd class="mt-0.5 break-words text-slate-900">
                                @{{ row.requested_by_username }}
                            </dd>
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <dt class="font-medium text-slate-600">
                                Waktu Pengajuan
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                <DateLabel :value="row.created_at" show-time />
                            </dd>
                        </div>
                    </dl>

                    <ReuseOwnHouseholdNotice :row="row" />

                    <div class="border-t border-slate-100 pt-3">
                        <ReuseChangeComparison :row="row" />
                    </div>

                    <div
                        v-if="row.can.decide"
                        class="border-t border-slate-100 pt-3"
                    >
                        <ReuseDecisionActions :row="row" :stacked="false" />
                    </div>
                </div>
            </template>
        </DataTable>

        <ConfirmDialog
            :open="approveTarget !== null"
            title="Setujui Pengajuan Perubahan Data?"
            :description="approveDescription"
            confirm-label="Setujui Perubahan"
            cancel-label="Batal"
            :processing="decisionForm.processing"
            @update:open="handleApproveOpenChange"
            @confirm="confirmApprove"
        />

        <ConfirmDialog
            :open="rejectTarget !== null"
            title="Tolak Pengajuan Perubahan Data?"
            :description="rejectDescription"
            confirm-label="Tolak Pengajuan"
            cancel-label="Batal"
            variant="destructive"
            :require-reason="true"
            reason-label="Alasan Penolakan"
            reason-placeholder="Tuliskan alasan penolakan agar warga mengetahui tindak lanjutnya..."
            :reason-error="decisionForm.errors.review_note"
            :processing="decisionForm.processing"
            @update:open="handleRejectOpenChange"
            @confirm="confirmReject"
        />
    </div>
</template>
