<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    ChevronRight,
    FilePlus2,
    Info,
    Plus,
    Send,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import {
    DataTable,
    DateLabel,
    EmptyState,
    StatusBadge,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    create as createDocument,
    index as indexDocuments,
    show as showDocument,
} from '@/routes/dokumen';
import type {
    AttachmentPolicy,
    DocumentRequestStatus,
    DokumenIndexProps,
} from '@/types/pages/Dokumen';
import type { DataTableColumn } from '@/types/shared';

type StatusFilterValue = 'semua' | DocumentRequestStatus;

const props = defineProps<DokumenIndexProps>();

const STATUS_FILTER_OPTIONS: ReadonlyArray<{
    value: StatusFilterValue;
    label: string;
}> = [
    { value: 'semua', label: 'Semua status' },
    { value: 'diajukan', label: 'Diajukan' },
    { value: 'perlu_perbaikan', label: 'Perlu Perbaikan' },
    { value: 'diverifikasi', label: 'Diverifikasi' },
    { value: 'disetujui', label: 'Disetujui' },
    { value: 'dicetak', label: 'Dicetak' },
    { value: 'siap_diambil', label: 'Siap Diambil' },
    { value: 'diambil', label: 'Selesai' },
    { value: 'ditolak', label: 'Ditolak' },
    { value: 'dibatalkan', label: 'Dibatalkan' },
];

const ATTACHMENT_POLICY_META: Record<
    AttachmentPolicy,
    { label: string; className: string }
> = {
    none: {
        label: 'Tidak perlu lampiran',
        className: 'border-slate-200 bg-slate-100 text-slate-700',
    },
    optional: {
        label: 'Lampiran opsional',
        className: 'border-blue-200 bg-blue-50 text-blue-700',
    },
    required: {
        label: 'Wajib lampiran',
        className: 'border-amber-200 bg-amber-100 text-amber-800',
    },
};

const columns: DataTableColumn[] = [
    {
        key: 'jenis',
        label: 'Jenis Surat',
        class: 'min-w-44 whitespace-normal',
    },
    {
        key: 'applicant_name',
        label: 'Pemohon',
        class: 'min-w-36 whitespace-normal',
    },
    {
        key: 'purpose',
        label: 'Keperluan',
        class: 'max-w-xs whitespace-normal',
    },
    {
        key: 'letter_number',
        label: 'No. Surat',
        class: 'whitespace-nowrap',
    },
    {
        key: 'status',
        label: 'Status',
        class: 'min-w-44 whitespace-normal',
    },
    {
        key: 'created_at',
        label: 'Tanggal Ajukan',
        class: 'whitespace-nowrap',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'whitespace-nowrap',
    },
];

const typePickerOpen = ref(false);
const filtering = ref(false);
const selectedStatus = ref<StatusFilterValue>(props.filters.status);

watch(
    () => props.filters.status,
    (nextStatus) => {
        selectedStatus.value = nextStatus;
    },
);

const isFiltered = computed(() => props.filters.status !== 'semua');

const emptyDescription = computed(() =>
    isFiltered.value
        ? 'Tidak ada pengajuan surat dengan status yang dipilih.'
        : 'Belum ada pengajuan surat untuk KK Anda. Mulai pengajuan baru sesuai kebutuhan.',
);

function attachmentPolicyMeta(policy: AttachmentPolicy): {
    label: string;
    className: string;
} {
    return ATTACHMENT_POLICY_META[policy] ?? ATTACHMENT_POLICY_META.optional;
}

function applyFilter(status: StatusFilterValue): void {
    selectedStatus.value = status;

    router.get(indexDocuments().url, status === 'semua' ? {} : { status }, {
        preserveState: true,
        replace: true,
        onStart: () => {
            filtering.value = true;
        },
        onFinish: () => {
            filtering.value = false;
        },
    });
}

function handleStatusChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    applyFilter(value as StatusFilterValue);
}
</script>

<template>
    <Head title="Surat Saya" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Surat Saya
                </h1>
                <p class="text-sm text-slate-600">
                    Ajukan surat keterangan dan pantau perkembangan pengajuan
                    untuk KK Anda.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="typePickerOpen = true"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Ajukan Surat</span>
            </Button>
        </header>

        <div
            v-if="!props.can.create"
            role="status"
            class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950"
        >
            <Info
                class="mt-0.5 size-5 shrink-0 text-blue-700"
                aria-hidden="true"
            />
            <div class="min-w-0 space-y-0.5">
                <p class="font-semibold">Pengajuan Surat Baru Tidak Tersedia</p>
                <p class="leading-relaxed text-blue-900">
                    Pengajuan surat hanya tersedia untuk KK berstatus aktif.
                    Anda tetap dapat membuka riwayat pengajuan sebelumnya.
                </p>
            </div>
        </div>

        <DataTable
            :items="props.requests"
            :columns="columns"
            row-key="public_id"
            empty-title="Belum ada pengajuan surat"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="grid w-full gap-1.5 sm:max-w-xs">
                        <Label
                            for="dokumen-status-filter"
                            class="text-sm font-medium text-slate-900"
                        >
                            Filter Status Pengajuan
                        </Label>
                        <Select
                            :model-value="selectedStatus"
                            :disabled="filtering"
                            @update:model-value="handleStatusChange"
                        >
                            <SelectTrigger
                                id="dokumen-status-filter"
                                class="min-h-11 w-full rounded-xl bg-white"
                            >
                                <SelectValue placeholder="Pilih status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in STATUS_FILTER_OPTIONS"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-if="isFiltered"
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="filtering"
                            @click="applyFilter('semua')"
                        >
                            Tampilkan Semua
                        </Button>
                    </div>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="isFiltered"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200"
                    @click="applyFilter('semua')"
                >
                    Tampilkan Semua Status
                </Button>
                <Button
                    v-else-if="props.can.create"
                    type="button"
                    class="min-h-11 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                    @click="typePickerOpen = true"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Ajukan Surat</span>
                </Button>
            </template>

            <template #cell-jenis="{ row }">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800"
                        >
                            {{ row.jenis.code }}
                        </span>
                        <span
                            v-if="row.kind === 'salinan'"
                            class="inline-flex items-center rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800"
                        >
                            Salinan
                        </span>
                    </div>
                    <p class="font-medium text-slate-900">
                        {{ row.jenis.name }}
                    </p>
                </div>
            </template>

            <template #cell-applicant_name="{ row }">
                <span class="font-medium text-slate-900">
                    {{ row.applicant_name }}
                </span>
            </template>

            <template #cell-purpose="{ row }">
                <p class="line-clamp-2 text-sm break-words text-slate-700">
                    {{ row.purpose }}
                </p>
            </template>

            <template #cell-letter_number="{ row }">
                <span
                    v-if="row.letter_number"
                    class="font-mono text-xs font-medium text-slate-900 tabular-nums"
                >
                    {{ row.letter_number }}
                </span>
                <span v-else class="text-slate-500">-</span>
            </template>

            <template #cell-status="{ row }">
                <div class="space-y-1.5">
                    <StatusBadge module="surat" :status="row.status" />

                    <p
                        v-if="row.status === 'perlu_perbaikan'"
                        class="flex items-center gap-1 text-xs font-medium text-amber-800"
                    >
                        <AlertCircle
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>Perlu diperbaiki warga</span>
                    </p>

                    <p
                        v-else-if="row.status === 'siap_diambil'"
                        class="flex items-center gap-1 text-xs font-medium text-[#047857]"
                    >
                        <CheckCircle2
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>Siap diambil di pengurus RT</span>
                    </p>

                    <p
                        v-if="row.forwarded_to_rw_at !== null"
                        class="flex items-center gap-1 text-xs font-medium text-blue-700"
                    >
                        <Send class="size-3 shrink-0" aria-hidden="true" />
                        <span>Diteruskan ke RW/Desa</span>
                    </p>
                </div>
            </template>

            <template #cell-created_at="{ row }">
                <DateLabel
                    :value="row.created_at"
                    show-time
                    class="text-xs text-slate-600"
                />
            </template>

            <template #cell-actions="{ row }">
                <Link
                    :href="showDocument(row.public_id).url"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    Detail
                </Link>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div
                            class="flex min-w-0 flex-wrap items-center gap-1.5"
                        >
                            <span
                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800"
                            >
                                {{ row.jenis.code }}
                            </span>
                            <span
                                v-if="row.kind === 'salinan'"
                                class="inline-flex items-center rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800"
                            >
                                Salinan
                            </span>
                        </div>

                        <StatusBadge module="surat" :status="row.status" />
                    </div>

                    <div class="min-w-0 space-y-1">
                        <p
                            class="text-base font-semibold break-words text-slate-900"
                        >
                            {{ row.jenis.name }}
                        </p>
                        <p class="text-sm break-words text-slate-600">
                            {{ row.purpose }}
                        </p>
                    </div>

                    <div
                        v-if="row.status === 'perlu_perbaikan'"
                        class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-900"
                    >
                        <AlertCircle
                            class="mt-0.5 size-4 shrink-0 text-amber-700"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 space-y-0.5">
                            <p>Perlu diperbaiki warga</p>
                            <p
                                v-if="row.status_note"
                                class="font-normal break-words text-amber-800"
                            >
                                {{ row.status_note }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-else-if="row.status === 'siap_diambil'"
                        class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-3 py-2.5 text-xs font-medium text-[#065F46]"
                    >
                        <CheckCircle2
                            class="size-4 shrink-0 text-[#047857]"
                            aria-hidden="true"
                        />
                        <span>Siap diambil di pengurus RT</span>
                    </div>

                    <div
                        v-if="row.forwarded_to_rw_at !== null"
                        class="flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-medium text-blue-800"
                    >
                        <Send class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>Diteruskan ke RW/Desa</span>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-slate-500">Pemohon</dt>
                            <dd class="text-right font-medium text-slate-900">
                                {{ row.applicant_name }}
                            </dd>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-slate-500">No. Surat</dt>
                            <dd
                                class="text-right font-medium text-slate-900"
                                :class="
                                    row.letter_number
                                        ? 'font-mono tabular-nums'
                                        : ''
                                "
                            >
                                {{ row.letter_number ?? '-' }}
                            </dd>
                        </div>

                        <div
                            class="flex items-start justify-between gap-3 sm:col-span-2"
                        >
                            <dt class="shrink-0 text-slate-500">
                                Tanggal Ajukan
                            </dt>
                            <dd class="text-right font-medium text-slate-800">
                                <DateLabel :value="row.created_at" show-time />
                            </dd>
                        </div>
                    </dl>

                    <div class="border-t border-slate-100 pt-3">
                        <Link
                            :href="showDocument(row.public_id).url"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            Detail
                        </Link>
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog v-model:open="typePickerOpen">
            <DialogContent class="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-slate-900">
                        Pilih Jenis Surat
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Pilih jenis surat yang ingin diajukan untuk anggota KK
                        berstatus aktif.
                    </DialogDescription>
                </DialogHeader>

                <EmptyState
                    v-if="props.document_types.length === 0"
                    title="Belum ada jenis surat aktif"
                    description="Pengurus RT belum mengaktifkan jenis surat yang dapat diajukan."
                    :icon="FilePlus2"
                />

                <div
                    v-else
                    class="max-h-[65dvh] space-y-2.5 overflow-y-auto pr-1"
                >
                    <Link
                        v-for="docType in props.document_types"
                        :key="docType.public_id"
                        :href="createDocument(docType.public_id).url"
                        class="group flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-[#047857] hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        @click="typePickerOpen = false"
                    >
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800"
                                >
                                    {{ docType.code }}
                                </span>
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        attachmentPolicyMeta(
                                            docType.attachment_policy,
                                        ).className
                                    "
                                >
                                    {{
                                        attachmentPolicyMeta(
                                            docType.attachment_policy,
                                        ).label
                                    }}
                                </span>
                            </div>

                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ docType.name }}
                            </p>

                            <p
                                v-if="docType.description"
                                class="text-xs leading-relaxed break-words text-slate-600"
                            >
                                {{ docType.description }}
                            </p>
                        </div>

                        <ChevronRight
                            class="size-5 shrink-0 text-slate-400 transition-colors group-hover:text-[#047857]"
                            aria-hidden="true"
                        />
                    </Link>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
