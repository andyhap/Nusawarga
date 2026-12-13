<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import {
    AlertCircle,
    CheckCircle2,
    FileBarChart,
    Lock,
    Send,
    Users,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    ConfirmDialog,
    DateLabel,
    EmptyState,
    Money,
    MonthLabel,
    StatusBadge,
} from '@/components/shared';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { formatMonthLabel } from '@/lib/format';
import {
    approve as approveCashReport,
    reject as rejectCashReport,
    submit as submitCashReport,
} from '@/routes/pengurus/laporan-kas';
import type {
    CashReportSnapshot,
    PengurusCashReportRow,
    PengurusLaporanKasIndexProps,
} from '@/types/pages/Keuangan';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<PengurusLaporanKasIndexProps>();

const [DefineSnapshotDetail, ReuseSnapshotDetail] = createReusableTemplate<{
    snapshot: CashReportSnapshot;
}>();

const actionError = ref<string | null>(null);

const submitTarget = ref<{ periodMonth: string; isResubmit: boolean } | null>(
    null,
);
const submitProcessing = ref(false);

const approveTarget = ref<PengurusCashReportRow | null>(null);
const approveProcessing = ref(false);

const rejectTarget = ref<PengurusCashReportRow | null>(null);
const rejectProcessing = ref(false);
const rejectReasonError = ref<string | undefined>(undefined);

const isAnyActionBusy = computed(
    () =>
        submitProcessing.value ||
        approveProcessing.value ||
        rejectProcessing.value,
);

const submitDialogTitle = computed(() =>
    submitTarget.value?.isResubmit
        ? 'Ajukan Ulang Laporan Kas?'
        : 'Ajukan Laporan Kas Bulanan?',
);

const submitDialogDescription = computed(() => {
    if (!submitTarget.value) {
        return '';
    }

    const monthLabel = formatMonthLabel(submitTarget.value.periodMonth);

    if (submitTarget.value.isResubmit) {
        return `Laporan kas periode ${monthLabel} akan dihitung ulang dan diajukan ke Ketua RT. Pengajuan ini akan langsung mengunci kembali bulan ${monthLabel} dari pencatatan entri kas baru hingga diperiksa Ketua RT.`;
    }

    return `Laporan kas periode ${monthLabel} akan diajukan ke Ketua RT. Pengajuan ini akan langsung mengunci bulan ${monthLabel} sehingga Bendahara tidak dapat mencatat entri kas baru pada bulan tersebut selama menunggu persetujuan maupun setelah terbit.`;
});

const approveDialogDescription = computed(() => {
    if (!approveTarget.value) {
        return '';
    }

    const monthLabel = formatMonthLabel(approveTarget.value.period_month);

    return `Laporan kas periode ${monthLabel} akan disetujui, dibekukan sebagai arsip resmi, dan langsung diterbitkan agar dapat dibaca oleh seluruh warga ${rtLabel.value}.`;
});

const rejectDialogDescription = computed(() => {
    if (!rejectTarget.value) {
        return '';
    }

    const monthLabel = formatMonthLabel(rejectTarget.value.period_month);

    return `Laporan kas periode ${monthLabel} akan ditolak dan kunci bulan dibuka kembali agar Bendahara dapat mencatat koreksi sebelum mengajukan ulang.`;
});

function openSubmitConfirm(periodMonth: string, isResubmit: boolean): void {
    if (isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    submitTarget.value = { periodMonth, isResubmit };
}

function handleSubmitOpenChange(nextOpen: boolean): void {
    if (submitProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        submitTarget.value = null;
    }
}

function confirmSubmit(): void {
    if (!submitTarget.value || submitProcessing.value) {
        return;
    }

    const { periodMonth } = submitTarget.value;

    router.post(
        submitCashReport(periodMonth).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                submitProcessing.value = true;
            },
            onFinish: () => {
                submitProcessing.value = false;
            },
            onSuccess: () => {
                submitTarget.value = null;
            },
            onError: (errors) => {
                submitTarget.value = null;
                actionError.value =
                    errors.period_month ??
                    errors.status ??
                    'Gagal mengajukan laporan kas bulanan.';
            },
        },
    );
}

function openApproveConfirm(report: PengurusCashReportRow): void {
    if (!report.can.approve || isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    approveTarget.value = report;
}

function handleApproveOpenChange(nextOpen: boolean): void {
    if (approveProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        approveTarget.value = null;
    }
}

function confirmApprove(): void {
    if (!approveTarget.value || approveProcessing.value) {
        return;
    }

    router.post(
        approveCashReport(approveTarget.value.period_month).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                approveProcessing.value = true;
            },
            onFinish: () => {
                approveProcessing.value = false;
            },
            onSuccess: () => {
                approveTarget.value = null;
            },
            onError: (errors) => {
                approveTarget.value = null;
                actionError.value =
                    errors.status ??
                    errors.period_month ??
                    'Gagal menyetujui dan menerbitkan laporan kas.';
            },
        },
    );
}

function openRejectConfirm(report: PengurusCashReportRow): void {
    if (!report.can.reject || isAnyActionBusy.value) {
        return;
    }

    actionError.value = null;
    rejectReasonError.value = undefined;
    rejectTarget.value = report;
}

function handleRejectOpenChange(nextOpen: boolean): void {
    if (rejectProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        rejectTarget.value = null;
        rejectReasonError.value = undefined;
    }
}

function confirmReject(payload: { reason: string }): void {
    if (!rejectTarget.value || rejectProcessing.value) {
        return;
    }

    rejectReasonError.value = undefined;

    router.post(
        rejectCashReport(rejectTarget.value.period_month).url,
        { rejection_note: payload.reason },
        {
            preserveScroll: true,
            onStart: () => {
                rejectProcessing.value = true;
            },
            onFinish: () => {
                rejectProcessing.value = false;
            },
            onSuccess: () => {
                rejectTarget.value = null;
                rejectReasonError.value = undefined;
            },
            onError: (errors) => {
                if (errors.rejection_note) {
                    rejectReasonError.value = errors.rejection_note;

                    return;
                }

                rejectTarget.value = null;
                actionError.value =
                    errors.status ??
                    errors.period_month ??
                    'Gagal menolak laporan kas bulanan.';
            },
        },
    );
}
</script>

<template>
    <Head title="Laporan Kas Bulanan" />

    <DefineSnapshotDetail v-slot="{ snapshot }">
        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">Saldo Awal</p>
                    <p class="mt-1 text-base font-bold text-slate-900">
                        <Money :amount="snapshot.opening_balance" />
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Total Pemasukan
                    </p>
                    <p class="mt-1 text-base font-bold text-slate-900">
                        <Money :amount="snapshot.total_in" />
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Total Pengeluaran
                    </p>
                    <p class="mt-1 text-base font-bold text-slate-900">
                        <Money :amount="snapshot.total_out" />
                    </p>
                </div>

                <div
                    class="rounded-xl border border-emerald-200 bg-[#ECFDF5] p-3.5"
                >
                    <p class="text-xs font-medium text-[#047857]">
                        Saldo Akhir
                    </p>
                    <p class="mt-1 text-base font-bold text-[#047857]">
                        <Money :amount="snapshot.closing_balance" />
                    </p>
                </div>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm"
            >
                <div class="flex items-center gap-2 text-slate-700">
                    <Users
                        class="size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <span class="font-medium">Kepatuhan Iuran Warga</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-[#047857] tabular-nums">
                        {{ snapshot.dues_compliance.paid_percentage }}%
                    </span>
                    <span class="text-xs text-slate-600 tabular-nums">
                        ({{ snapshot.dues_compliance.paid_households }}/{{
                            snapshot.dues_compliance.eligible_households
                        }}
                        KK lunas)
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div
                    class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4"
                >
                    <h3 class="text-xs font-semibold text-slate-700">
                        Rincian per Pos
                    </h3>
                    <p
                        v-if="snapshot.by_post.length === 0"
                        class="text-xs text-slate-500"
                    >
                        Tidak ada mutasi pos pada periode ini.
                    </p>
                    <ul v-else class="space-y-2 text-xs">
                        <li
                            v-for="post in snapshot.by_post"
                            :key="post.dues_type_public_id ?? post.name"
                            class="space-y-1 rounded-lg border border-slate-100 bg-slate-50 p-2.5"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="min-w-0 font-semibold text-slate-900"
                                >
                                    {{ post.name }}
                                </span>
                                <span
                                    class="shrink-0 font-bold"
                                    :class="
                                        post.net >= 0
                                            ? 'text-[#047857]'
                                            : 'text-red-700'
                                    "
                                >
                                    <Money :amount="post.net" />
                                </span>
                            </div>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-slate-600"
                            >
                                <span>
                                    Masuk:
                                    <Money :amount="post.total_in" />
                                </span>
                                <span>
                                    Keluar:
                                    <Money :amount="post.total_out" />
                                </span>
                            </div>
                        </li>
                    </ul>
                </div>

                <div
                    class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4"
                >
                    <h3 class="text-xs font-semibold text-slate-700">
                        Rincian per Kategori
                    </h3>
                    <p
                        v-if="snapshot.by_category.length === 0"
                        class="text-xs text-slate-500"
                    >
                        Tidak ada mutasi kategori pada periode ini.
                    </p>
                    <ul v-else class="space-y-2 text-xs">
                        <li
                            v-for="cat in snapshot.by_category"
                            :key="`${cat.category_public_id ?? cat.name}-${cat.direction}`"
                            class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    class="inline-flex shrink-0 items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                                    :class="
                                        cat.direction === 'masuk'
                                            ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                            : 'border-red-200 bg-red-50 text-red-700'
                                    "
                                >
                                    {{
                                        cat.direction === 'masuk'
                                            ? 'Masuk'
                                            : 'Keluar'
                                    }}
                                </span>
                                <span
                                    class="truncate font-medium text-slate-900"
                                >
                                    {{ cat.name }}
                                </span>
                            </div>
                            <Money
                                :amount="cat.total"
                                class="shrink-0 font-semibold text-slate-900"
                            />
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </DefineSnapshotDetail>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Laporan Kas Bulanan
            </h1>
            <p class="text-sm text-slate-600">
                Pengajuan laporan kas bulanan oleh Bendahara (mengunci bulan)
                serta persetujuan penerbitan oleh Ketua RT. Bulan berjalan:
                <MonthLabel
                    :value="props.current_month"
                    class="font-medium text-slate-900"
                />.
            </p>
        </header>

        <Alert
            v-if="actionError"
            variant="destructive"
            role="alert"
            class="rounded-2xl border-red-200 bg-red-50 text-red-900"
        >
            <AlertCircle class="size-4" aria-hidden="true" />
            <AlertTitle>Aksi Tidak Dapat Diproses</AlertTitle>
            <AlertDescription>{{ actionError }}</AlertDescription>
        </Alert>

        <section
            v-if="props.next_submittable"
            aria-labelledby="next-submittable-heading"
            class="space-y-5 rounded-2xl border border-emerald-200 bg-white p-4 sm:p-6"
        >
            <div
                class="flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-[#ECFDF5] px-3 py-0.5 text-xs font-semibold text-[#047857]"
                        >
                            <FileBarChart class="size-3.5" aria-hidden="true" />
                            <span>Siap Diajukan</span>
                        </span>
                    </div>
                    <h2
                        id="next-submittable-heading"
                        class="text-lg font-bold text-slate-900"
                    >
                        Periode
                        <MonthLabel
                            :value="props.next_submittable.period_month"
                        />
                    </h2>
                    <p class="flex items-center gap-1.5 text-xs text-slate-600">
                        <Lock class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>
                            Pengajuan laporan akan mengunci bulan
                            <MonthLabel
                                :value="props.next_submittable.period_month"
                            />
                            dari pencatatan entri kas baru.
                        </span>
                    </p>
                </div>

                <Button
                    v-if="props.next_submittable.can_submit"
                    type="button"
                    class="min-h-11 shrink-0 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    :disabled="isAnyActionBusy"
                    @click="
                        openSubmitConfirm(
                            props.next_submittable.period_month,
                            false,
                        )
                    "
                >
                    <Send class="size-4" aria-hidden="true" />
                    <span>Ajukan Laporan</span>
                </Button>
            </div>

            <ReuseSnapshotDetail :snapshot="props.next_submittable.snapshot" />
        </section>

        <section aria-labelledby="report-history-heading" class="space-y-4">
            <h2
                id="report-history-heading"
                class="text-base font-semibold text-slate-900"
            >
                Riwayat Laporan Kas Bulanan
            </h2>

            <EmptyState
                v-if="props.reports.length === 0"
                :icon="FileBarChart"
                title="Belum ada laporan kas bulanan"
                description="Laporan kas bulanan yang diajukan oleh Bendahara akan tampil di sini untuk diperiksa dan diterbitkan oleh Ketua RT."
            />

            <div v-else class="space-y-4">
                <article
                    v-for="report in props.reports"
                    :key="report.public_id"
                    class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-bold text-slate-900">
                                    <MonthLabel :value="report.period_month" />
                                </h3>
                                <StatusBadge
                                    module="laporan_kas"
                                    :status="report.status"
                                />
                            </div>

                            <div
                                class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4"
                            >
                                <span>
                                    Diajukan oleh:
                                    <strong class="font-medium text-slate-900">
                                        {{ report.submitted_by_name }}
                                    </strong>
                                    (<DateLabel :value="report.submitted_at" />)
                                </span>
                                <span v-if="report.approved_by_name">
                                    {{
                                        report.status === 'ditolak'
                                            ? 'Ditolak oleh:'
                                            : 'Disetujui oleh:'
                                    }}
                                    <strong class="font-medium text-slate-900">
                                        {{ report.approved_by_name }}
                                    </strong>
                                    <template v-if="report.approved_at">
                                        (<DateLabel
                                            :value="report.approved_at"
                                        />)
                                    </template>
                                </span>
                            </div>
                        </div>

                        <div
                            v-if="
                                report.can.resubmit ||
                                report.can.approve ||
                                report.can.reject
                            "
                            class="flex flex-wrap items-center gap-2"
                        >
                            <Button
                                v-if="report.can.resubmit"
                                type="button"
                                class="min-h-11 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                                :disabled="isAnyActionBusy"
                                @click="
                                    openSubmitConfirm(report.period_month, true)
                                "
                            >
                                <Send class="size-4" aria-hidden="true" />
                                <span>Ajukan Ulang Laporan</span>
                            </Button>

                            <Button
                                v-if="report.can.approve"
                                type="button"
                                class="min-h-11 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                                :disabled="isAnyActionBusy"
                                @click="openApproveConfirm(report)"
                            >
                                <CheckCircle2
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>Setujui &amp; Terbitkan</span>
                            </Button>

                            <Button
                                v-if="report.can.reject"
                                type="button"
                                variant="destructive"
                                class="min-h-11 gap-2 rounded-xl"
                                :disabled="isAnyActionBusy"
                                @click="openRejectConfirm(report)"
                            >
                                <XCircle class="size-4" aria-hidden="true" />
                                <span>Tolak Laporan</span>
                            </Button>
                        </div>
                    </div>

                    <Alert
                        v-if="
                            report.status === 'ditolak' && report.rejection_note
                        "
                        variant="destructive"
                        role="alert"
                        class="rounded-xl border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle class="size-4" aria-hidden="true" />
                        <AlertTitle>Alasan Penolakan</AlertTitle>
                        <AlertDescription>
                            {{ report.rejection_note }}
                        </AlertDescription>
                    </Alert>

                    <ReuseSnapshotDetail :snapshot="report.snapshot" />
                </article>
            </div>
        </section>

        <ConfirmDialog
            :open="submitTarget !== null"
            :title="submitDialogTitle"
            :description="submitDialogDescription"
            :confirm-label="
                submitTarget?.isResubmit
                    ? 'Ajukan Ulang Laporan'
                    : 'Ajukan Laporan'
            "
            :processing="submitProcessing"
            @update:open="handleSubmitOpenChange"
            @confirm="confirmSubmit"
        />

        <ConfirmDialog
            :open="approveTarget !== null"
            title="Setujui & Terbitkan Laporan Kas?"
            :description="approveDialogDescription"
            confirm-label="Setujui & Terbitkan"
            :processing="approveProcessing"
            @update:open="handleApproveOpenChange"
            @confirm="confirmApprove"
        />

        <ConfirmDialog
            :open="rejectTarget !== null"
            variant="destructive"
            title="Tolak Laporan Kas Bulanan?"
            :description="rejectDialogDescription"
            confirm-label="Tolak Laporan"
            :require-reason="true"
            reason-label="Alasan Penolakan"
            reason-placeholder="Tuliskan alasan penolakan atau koreksi yang diperlukan..."
            :reason-error="rejectReasonError"
            :processing="rejectProcessing"
            @update:open="handleRejectOpenChange"
            @confirm="confirmReject"
        />
    </div>
</template>
