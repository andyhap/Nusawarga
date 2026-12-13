<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { RotateCcw, Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    StatusBadge,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    index as whatsappIndex,
    resend as resendWhatsApp,
} from '@/routes/pengurus/whatsapp';
import type {
    PengurusWhatsAppIndexProps,
    WhatsAppMessageRow,
    WhatsAppMessageStatus,
} from '@/types/pages/Dokumen';
import type { DataTableColumn } from '@/types/shared';

const props = defineProps<PengurusWhatsAppIndexProps>();

const TEMPLATE_LABELS: Record<string, string> = {
    'dokumen.siap_diambil': 'Surat Siap Diambil',
    'dokumen.perlu_perbaikan': 'Surat Perlu Perbaikan',
    'dokumen.ditolak': 'Surat Ditolak',
};

const columns: DataTableColumn[] = [
    { key: 'time', label: 'Waktu', class: 'align-top whitespace-nowrap' },
    { key: 'recipient', label: 'Tujuan KK', class: 'align-top' },
    {
        key: 'message',
        label: 'Pesan & Template',
        class: 'max-w-md align-top whitespace-normal',
    },
    { key: 'status', label: 'Status', class: 'align-top whitespace-nowrap' },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-nowrap',
    },
];

const expandedIds = ref<string[]>([]);
const resendTarget = ref<WhatsAppMessageRow | null>(null);
const resendProcessing = ref(false);

const hasActiveFilter = computed(() => props.filters.status !== 'semua');

const emptyDescription = computed(() =>
    hasActiveFilter.value
        ? 'Tidak ada pesan WhatsApp pada status yang dipilih. Reset filter untuk melihat seluruh log.'
        : 'Log antrean, pengiriman, dan kegagalan pesan WhatsApp pengajuan surat akan tercatat di sini.',
);

const resendConfirmDescription = computed(() => {
    if (!resendTarget.value) {
        return '';
    }

    if (!resendTarget.value.to_number) {
        return `Pesan untuk ${resendTarget.value.household_label} akan dijadwalkan ulang. Pastikan nomor WhatsApp KK sudah diisi agar pengiriman dapat diproses.`;
    }

    return `Pesan untuk ${resendTarget.value.household_label} (${resendTarget.value.to_number}) akan dibuat ulang dan dimasukkan kembali ke antrean pengiriman WhatsApp.`;
});

function templateLabel(key: string): string {
    return TEMPLATE_LABELS[key] ?? key;
}

function isSafeRelativeUrl(url: string | null): url is string {
    return (
        typeof url === 'string' && url.startsWith('/') && !url.startsWith('//')
    );
}

function isBodyLong(body: string): boolean {
    return body.length > 120 || body.includes('\n');
}

function isBodyExpanded(publicId: string): boolean {
    return expandedIds.value.includes(publicId);
}

function toggleBodyExpanded(publicId: string): void {
    if (isBodyExpanded(publicId)) {
        expandedIds.value = expandedIds.value.filter((id) => id !== publicId);
        return;
    }

    expandedIds.value = [...expandedIds.value, publicId];
}

function applyStatusFilter(status: 'semua' | WhatsAppMessageStatus): void {
    router.get(
        whatsappIndex().url,
        { status },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function handleStatusSelectChange(value: unknown): void {
    if (
        value === 'semua' ||
        value === 'queued' ||
        value === 'sent' ||
        value === 'failed'
    ) {
        applyStatusFilter(value);
    }
}

function openResendDialog(row: WhatsAppMessageRow): void {
    resendTarget.value = row;
}

function handleResendOpenChange(nextOpen: boolean): void {
    if (resendProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        resendTarget.value = null;
    }
}

function confirmResend(): void {
    if (!resendTarget.value || resendProcessing.value) {
        return;
    }

    router.post(
        resendWhatsApp(resendTarget.value.public_id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                resendProcessing.value = true;
            },
            onFinish: () => {
                resendProcessing.value = false;
            },
            onSuccess: () => {
                resendTarget.value = null;
            },
            onError: (errors) => {
                resendTarget.value = null;
                toast.error(
                    Object.values(errors)[0] ??
                        'Gagal menjadwalkan kirim ulang pesan WhatsApp.',
                );
            },
        },
    );
}
</script>

<template>
    <Head title="Log Pesan WhatsApp" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Log Pesan WhatsApp
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Pantau status antrean, pengiriman, dan kirim ulang pesan
                WhatsApp untuk pengajuan surat warga.
            </p>
        </header>

        <section
            aria-label="Ringkasan status pengiriman WhatsApp"
            class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4"
        >
            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <p class="text-xs font-medium text-slate-600">Dalam Antrean</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
                    {{ props.status_counts.queued }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <p class="text-xs font-medium text-slate-600">Terkirim</p>
                <p class="mt-1 text-2xl font-bold text-[#047857] tabular-nums">
                    {{ props.status_counts.sent }}
                </p>
            </div>

            <div
                class="rounded-2xl border p-4 sm:p-5"
                :class="
                    props.status_counts.failed > 0
                        ? 'border-red-200 bg-red-50/70'
                        : 'border-slate-200 bg-white'
                "
            >
                <p
                    class="text-xs font-medium"
                    :class="
                        props.status_counts.failed > 0
                            ? 'text-red-800'
                            : 'text-slate-600'
                    "
                >
                    Gagal Terkirim
                </p>
                <p
                    class="mt-1 text-2xl font-bold tabular-nums"
                    :class="
                        props.status_counts.failed > 0
                            ? 'text-red-700'
                            : 'text-slate-900'
                    "
                >
                    {{ props.status_counts.failed }}
                </p>
                <p
                    v-if="props.status_counts.failed > 0"
                    class="mt-1 text-xs text-red-800"
                >
                    Perlu diperiksa atau dikirim ulang.
                </p>
            </div>
        </section>

        <DataTable
            :items="props.messages"
            :columns="columns"
            row-key="public_id"
            empty-title="Belum ada log pesan WhatsApp"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="grid w-full gap-1.5 sm:w-64">
                        <Label
                            for="whatsapp-status-filter"
                            class="text-sm font-medium text-slate-900"
                        >
                            Filter Status
                        </Label>
                        <Select
                            :model-value="props.filters.status"
                            @update:model-value="handleStatusSelectChange"
                        >
                            <SelectTrigger
                                id="whatsapp-status-filter"
                                class="min-h-11 w-full rounded-xl bg-white"
                            >
                                <SelectValue placeholder="Pilih status pesan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">
                                    Semua Status
                                </SelectItem>
                                <SelectItem value="queued">
                                    Mengantre ({{ props.status_counts.queued }})
                                </SelectItem>
                                <SelectItem value="sent">
                                    Terkirim ({{ props.status_counts.sent }})
                                </SelectItem>
                                <SelectItem value="failed">
                                    Gagal ({{ props.status_counts.failed }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <Button
                        v-if="hasActiveFilter"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                        @click="applyStatusFilter('semua')"
                    >
                        <RotateCcw class="size-4" aria-hidden="true" />
                        <span>Reset Filter</span>
                    </Button>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="hasActiveFilter"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 bg-white"
                    @click="applyStatusFilter('semua')"
                >
                    Tampilkan Semua Status
                </Button>
            </template>

            <template #cell-time="{ row }">
                <DateLabel
                    :value="row.sent_at ?? row.created_at"
                    show-time
                    class="text-xs text-slate-700"
                />
            </template>

            <template #cell-recipient="{ row }">
                <div class="min-w-0 space-y-0.5">
                    <p class="font-medium text-slate-900">
                        {{ row.household_label }}
                    </p>
                    <p
                        class="text-xs tabular-nums"
                        :class="
                            row.to_number
                                ? 'font-mono text-slate-600'
                                : 'font-medium text-amber-800'
                        "
                    >
                        {{ row.to_number ?? 'Nomor WhatsApp belum diisi' }}
                    </p>
                </div>
            </template>

            <template #cell-message="{ row }">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-800">
                            {{ templateLabel(row.template_key) }}
                        </span>
                        <span
                            class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px] text-slate-600"
                        >
                            {{ row.template_key }}
                        </span>
                        <span
                            v-if="row.resent_from_public_id"
                            class="rounded-md border border-blue-200 bg-blue-50 px-1.5 py-0.5 text-[11px] font-medium text-blue-700"
                        >
                            Kirim ulang
                        </span>
                    </div>

                    <p
                        class="text-sm leading-relaxed break-words text-slate-700"
                        :class="
                            isBodyExpanded(row.public_id) ||
                            !isBodyLong(row.body)
                                ? 'whitespace-pre-line'
                                : 'line-clamp-2'
                        "
                    >
                        {{ row.body }}
                    </p>

                    <button
                        v-if="isBodyLong(row.body)"
                        type="button"
                        :aria-expanded="isBodyExpanded(row.public_id)"
                        class="inline-flex min-h-11 items-center rounded-lg px-2 text-xs font-semibold text-[#047857] hover:bg-emerald-50 hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        @click="toggleBodyExpanded(row.public_id)"
                    >
                        {{
                            isBodyExpanded(row.public_id)
                                ? 'Ringkas pesan'
                                : 'Lihat pesan lengkap'
                        }}
                    </button>

                    <div
                        v-if="row.last_error || row.status === 'failed'"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs leading-relaxed break-words text-red-800"
                    >
                        <span class="font-semibold">Alasan gagal:</span>
                        {{ row.last_error ?? 'Pengiriman gagal.' }}
                    </div>
                </div>
            </template>

            <template #cell-status="{ row }">
                <div class="space-y-1">
                    <StatusBadge module="whatsapp" :status="row.status" />
                    <p class="text-xs text-slate-600 tabular-nums">
                        Percobaan: {{ row.attempts }}
                    </p>
                </div>
            </template>

            <template #cell-actions="{ row }">
                <div
                    v-if="isSafeRelativeUrl(row.related_url) || row.can.resend"
                    class="inline-flex flex-wrap justify-end gap-2"
                >
                    <Link
                        v-if="isSafeRelativeUrl(row.related_url)"
                        :href="row.related_url"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        Lihat Pengajuan
                    </Link>

                    <Button
                        v-if="row.can.resend"
                        type="button"
                        class="min-h-11 gap-1.5 rounded-xl bg-[#047857] px-3.5 text-white hover:bg-[#065F46]"
                        @click="openResendDialog(row)"
                    >
                        <Send class="size-4" aria-hidden="true" />
                        <span>Kirim Ulang</span>
                    </Button>
                </div>
                <span v-else class="text-xs text-slate-500">-</span>
            </template>

            <template #mobile-card="{ row }">
                <div class="min-w-0 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ row.household_label }}
                            </p>
                            <p
                                class="text-xs break-all tabular-nums"
                                :class="
                                    row.to_number
                                        ? 'font-mono text-slate-600'
                                        : 'font-medium text-amber-800'
                                "
                            >
                                {{
                                    row.to_number ??
                                    'Nomor WhatsApp belum diisi'
                                }}
                            </p>
                        </div>

                        <StatusBadge
                            module="whatsapp"
                            :status="row.status"
                            class="shrink-0"
                        />
                    </div>

                    <dl
                        class="grid gap-1.5 border-t border-slate-100 pt-3 text-xs text-slate-600"
                    >
                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">Waktu:</dt>
                            <dd class="text-slate-900">
                                <DateLabel
                                    :value="row.sent_at ?? row.created_at"
                                    show-time
                                />
                            </dd>
                        </div>

                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">
                                Template:
                            </dt>
                            <dd class="min-w-0 break-all text-slate-800">
                                <span class="font-medium">{{
                                    templateLabel(row.template_key)
                                }}</span>
                                <span
                                    class="ml-1 font-mono text-[11px] text-slate-600"
                                >
                                    ({{ row.template_key }})
                                </span>
                            </dd>
                        </div>

                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">
                                Percobaan:
                            </dt>
                            <dd class="font-medium text-slate-900 tabular-nums">
                                {{ row.attempts }}
                            </dd>
                        </div>
                    </dl>

                    <div class="space-y-1.5 border-t border-slate-100 pt-3">
                        <p
                            class="text-sm leading-relaxed break-words text-slate-700"
                            :class="
                                isBodyExpanded(row.public_id) ||
                                !isBodyLong(row.body)
                                    ? 'whitespace-pre-line'
                                    : 'line-clamp-2'
                            "
                        >
                            {{ row.body }}
                        </p>

                        <button
                            v-if="isBodyLong(row.body)"
                            type="button"
                            :aria-expanded="isBodyExpanded(row.public_id)"
                            class="inline-flex min-h-11 items-center rounded-lg px-2 text-xs font-semibold text-[#047857] hover:bg-emerald-50 hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            @click="toggleBodyExpanded(row.public_id)"
                        >
                            {{
                                isBodyExpanded(row.public_id)
                                    ? 'Ringkas pesan'
                                    : 'Lihat pesan lengkap'
                            }}
                        </button>
                    </div>

                    <div
                        v-if="row.last_error || row.status === 'failed'"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs leading-relaxed break-words text-red-800"
                    >
                        <span class="font-semibold">Alasan gagal:</span>
                        {{ row.last_error ?? 'Pengiriman gagal.' }}
                    </div>

                    <div
                        v-if="
                            isSafeRelativeUrl(row.related_url) || row.can.resend
                        "
                        class="flex flex-col gap-2 pt-1 sm:flex-row"
                    >
                        <Link
                            v-if="isSafeRelativeUrl(row.related_url)"
                            :href="row.related_url"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-1"
                        >
                            Lihat Pengajuan
                        </Link>

                        <Button
                            v-if="row.can.resend"
                            type="button"
                            class="min-h-11 w-full gap-1.5 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:flex-1"
                            @click="openResendDialog(row)"
                        >
                            <Send class="size-4" aria-hidden="true" />
                            <span>Kirim Ulang</span>
                        </Button>
                    </div>
                </div>
            </template>
        </DataTable>

        <ConfirmDialog
            :open="resendTarget !== null"
            title="Kirim Ulang Pesan WhatsApp?"
            :description="resendConfirmDescription"
            confirm-label="Kirim Ulang"
            cancel-label="Batal"
            :processing="resendProcessing"
            @update:open="handleResendOpenChange"
            @confirm="confirmResend"
        />
    </div>
</template>
