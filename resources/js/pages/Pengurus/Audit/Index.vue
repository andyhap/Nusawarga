<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RotateCcw, Search } from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import { DataTable, DateLabel } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as auditIndex } from '@/routes/pengurus/audit';
import type { PengurusAuditIndexProps } from '@/types/pages/Audit';
import type { DataTableColumn } from '@/types/shared';

const ALL_MODULES_SENTINEL = 'semua modul';

const props = defineProps<PengurusAuditIndexProps>();

const filterForm = reactive({
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
    module:
        props.filters.module !== ''
            ? props.filters.module
            : ALL_MODULES_SENTINEL,
    actor: props.filters.actor,
});

watch(
    () => props.filters,
    (next) => {
        filterForm.date_from = next.date_from;
        filterForm.date_to = next.date_to;
        filterForm.module =
            next.module !== '' ? next.module : ALL_MODULES_SENTINEL;
        filterForm.actor = next.actor;
    },
    { deep: true },
);

const hasActiveFilters = computed(
    () =>
        props.filters.date_from !== '' ||
        props.filters.date_to !== '' ||
        props.filters.module !== '' ||
        props.filters.actor !== '',
);

const emptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Catatan audit tidak ditemukan'
        : 'Belum ada catatan audit',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Tidak ada catatan audit yang sesuai dengan filter tanggal, modul, atau pelaku saat ini.'
        : 'Aktivitas penting pada sistem akan tercatat secara otomatis di halaman ini.',
);

const auditColumns: DataTableColumn[] = [
    { key: 'occurred_at', label: 'Waktu' },
    { key: 'actor', label: 'Pelaku' },
    { key: 'action', label: 'Modul & Aksi' },
    { key: 'subject', label: 'Objek' },
    { key: 'detail', label: 'Perubahan' },
];

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.date_from !== '') {
        query.date_from = filterForm.date_from;
    }

    if (filterForm.date_to !== '') {
        query.date_to = filterForm.date_to;
    }

    if (
        filterForm.module !== '' &&
        filterForm.module !== ALL_MODULES_SENTINEL
    ) {
        query.module = filterForm.module;
    }

    if (filterForm.actor.trim() !== '') {
        query.actor = filterForm.actor.trim();
    }

    router.get(auditIndex().url, query, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    filterForm.date_from = '';
    filterForm.date_to = '';
    filterForm.module = ALL_MODULES_SENTINEL;
    filterForm.actor = '';

    router.get(
        auditIndex().url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}

function formatPayload(payload: Record<string, unknown>): string {
    return JSON.stringify(payload, null, 2);
}
</script>

<template>
    <Head title="Audit Log" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div>
            <h1
                class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl"
            >
                Audit Log
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Catatan aktivitas sistem yang hanya dapat dibaca oleh Ketua RT.
            </p>
        </div>

        <DataTable
            :items="logs"
            :columns="auditColumns"
            row-key="id"
            :empty-title="emptyTitle"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <form
                    class="rounded-2xl border border-slate-200 bg-white p-4"
                    @submit.prevent="applyFilters"
                >
                    <div
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.2fr)_auto] xl:items-end"
                    >
                        <div class="grid gap-1.5">
                            <Label
                                for="audit-date-from"
                                class="text-sm font-medium text-slate-900"
                            >
                                Dari Tanggal
                            </Label>
                            <Input
                                id="audit-date-from"
                                v-model="filterForm.date_from"
                                type="date"
                                class="min-h-11 rounded-xl"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="audit-date-to"
                                class="text-sm font-medium text-slate-900"
                            >
                                Sampai Tanggal
                            </Label>
                            <Input
                                id="audit-date-to"
                                v-model="filterForm.date_to"
                                type="date"
                                class="min-h-11 rounded-xl"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="audit-module"
                                class="text-sm font-medium text-slate-900"
                            >
                                Modul
                            </Label>
                            <Select v-model="filterForm.module">
                                <SelectTrigger
                                    id="audit-module"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue placeholder="Semua modul" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="ALL_MODULES_SENTINEL">
                                        Semua modul
                                    </SelectItem>
                                    <SelectItem
                                        v-for="mod in available_modules"
                                        :key="mod"
                                        :value="mod"
                                    >
                                        {{ mod }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="audit-actor"
                                class="text-sm font-medium text-slate-900"
                            >
                                Pelaku
                            </Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="audit-actor"
                                    v-model="filterForm.actor"
                                    type="search"
                                    placeholder="Cari username atau pelaku"
                                    class="min-h-11 rounded-xl pl-9"
                                />
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap gap-2 sm:col-span-2 sm:justify-end xl:col-span-1"
                        >
                            <Button
                                type="submit"
                                class="min-h-11 flex-1 rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:flex-initial"
                            >
                                Terapkan
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                                <span>Reset</span>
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
                    class="min-h-11 rounded-xl border-slate-200"
                    @click="resetFilters"
                >
                    Reset Filter
                </Button>
            </template>

            <template #cell-occurred_at="{ row }">
                <DateLabel
                    :value="row.occurred_at"
                    class="text-xs whitespace-nowrap text-slate-700"
                />
            </template>

            <template #cell-actor="{ row }">
                <div class="min-w-0">
                    <p class="font-medium text-slate-900">
                        {{ row.actor_label ?? 'Sistem' }}
                    </p>
                    <p
                        v-if="row.ip"
                        class="font-mono text-xs break-all text-slate-500"
                    >
                        {{ row.ip }}
                    </p>
                </div>
            </template>

            <template #cell-action="{ row }">
                <div class="flex flex-col items-start gap-1">
                    <span
                        class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                    >
                        {{ row.module || '-' }}
                    </span>
                    <span
                        class="font-mono text-xs font-medium break-all text-slate-900"
                    >
                        {{ row.action }}
                    </span>
                </div>
            </template>

            <template #cell-subject="{ row }">
                <div
                    v-if="row.subject_type || row.subject_id"
                    class="min-w-0 text-xs break-all text-slate-800"
                >
                    <span v-if="row.subject_type">{{ row.subject_type }}</span>
                    <span
                        v-if="row.subject_id"
                        class="font-mono text-slate-600"
                    >
                        #{{ row.subject_id }}
                    </span>
                </div>
                <span v-else class="text-xs text-slate-500">-</span>
            </template>

            <template #cell-detail="{ row }">
                <details
                    v-if="row.before || row.after"
                    class="max-w-md rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs"
                >
                    <summary
                        class="flex min-h-8 cursor-pointer items-center font-medium text-[#047857]"
                    >
                        Lihat perubahan
                    </summary>
                    <div class="mt-2 min-w-0 space-y-2">
                        <div v-if="row.before" class="min-w-0">
                            <p class="font-medium text-slate-600">Sebelum</p>
                            <pre
                                class="mt-1 max-w-full overflow-x-auto rounded-lg border border-slate-200 bg-white p-2 font-mono text-[11px] break-all whitespace-pre-wrap text-slate-800"
                                >{{ formatPayload(row.before) }}</pre>
                        </div>
                        <div v-if="row.after" class="min-w-0">
                            <p class="font-medium text-slate-600">Sesudah</p>
                            <pre
                                class="mt-1 max-w-full overflow-x-auto rounded-lg border border-slate-200 bg-white p-2 font-mono text-[11px] break-all whitespace-pre-wrap text-slate-800"
                                >{{ formatPayload(row.after) }}</pre>
                        </div>
                    </div>
                </details>
                <span v-else class="text-xs text-slate-500">-</span>
            </template>

            <template #mobile-card="{ row }">
                <div class="min-w-0 space-y-3">
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <span
                            class="font-mono text-xs font-semibold break-all text-slate-900"
                        >
                            {{ row.action }}
                        </span>
                        <span
                            class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                        >
                            {{ row.module || '-' }}
                        </span>
                    </div>

                    <dl class="grid gap-1.5 text-xs text-slate-600">
                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">Waktu:</dt>
                            <dd class="text-slate-900">
                                <DateLabel :value="row.occurred_at" />
                            </dd>
                        </div>

                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">Pelaku:</dt>
                            <dd class="font-medium break-all text-slate-900">
                                {{ row.actor_label ?? 'Sistem' }}
                            </dd>
                        </div>

                        <div
                            v-if="row.ip"
                            class="flex flex-wrap items-baseline gap-1.5"
                        >
                            <dt class="font-medium text-slate-500">IP:</dt>
                            <dd class="font-mono break-all text-slate-700">
                                {{ row.ip }}
                            </dd>
                        </div>

                        <div class="flex flex-wrap items-baseline gap-1.5">
                            <dt class="font-medium text-slate-500">Objek:</dt>
                            <dd class="break-all text-slate-800">
                                <template
                                    v-if="row.subject_type || row.subject_id"
                                >
                                    <span v-if="row.subject_type">{{
                                        row.subject_type
                                    }}</span>
                                    <span
                                        v-if="row.subject_id"
                                        class="font-mono text-slate-600"
                                    >
                                        #{{ row.subject_id }}
                                    </span>
                                </template>
                                <span v-else class="text-slate-500">-</span>
                            </dd>
                        </div>
                    </dl>

                    <details
                        v-if="row.before || row.after"
                        class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs"
                    >
                        <summary
                            class="flex min-h-11 cursor-pointer items-center font-medium text-[#047857]"
                        >
                            Lihat perubahan
                        </summary>
                        <div class="mt-2 min-w-0 space-y-2">
                            <div v-if="row.before" class="min-w-0">
                                <p class="font-medium text-slate-600">
                                    Sebelum
                                </p>
                                <pre
                                    class="mt-1 max-w-full overflow-x-auto rounded-lg border border-slate-200 bg-white p-2 font-mono text-[11px] break-all whitespace-pre-wrap text-slate-800"
                                    >{{ formatPayload(row.before) }}</pre>
                            </div>
                            <div v-if="row.after" class="min-w-0">
                                <p class="font-medium text-slate-600">
                                    Sesudah
                                </p>
                                <pre
                                    class="mt-1 max-w-full overflow-x-auto rounded-lg border border-slate-200 bg-white p-2 font-mono text-[11px] break-all whitespace-pre-wrap text-slate-800"
                                    >{{ formatPayload(row.after) }}</pre>
                            </div>
                        </div>
                    </details>
                </div>
            </template>
        </DataTable>
    </div>
</template>
