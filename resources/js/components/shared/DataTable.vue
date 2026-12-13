<script setup lang="ts" generic="T extends object">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { DataTableColumn, Paginated } from '@/types/shared';

const props = withDefaults(
    defineProps<{
        items: Paginated<T>;
        columns: DataTableColumn[];
        rowKey?: keyof T | ((row: T, idx: number) => string | number);
        emptyTitle?: string;
        emptyDescription?: string;
    }>(),
    {
        rowKey: undefined,
        emptyTitle: 'Belum ada data',
        emptyDescription: 'Data yang sesuai akan ditampilkan di sini.',
    },
);

defineSlots<{
    toolbar?: () => unknown;
    'mobile-card'?: (props: { row: T; index: number }) => unknown;
    'empty-action'?: () => unknown;
    [key: `cell-${string}`]:
        | ((props: { row: T; index: number }) => unknown)
        | undefined;
}>();

function resolveRowKey(row: T, index: number): string | number {
    if (typeof props.rowKey === 'function') {
        return props.rowKey(row, index);
    }

    if (props.rowKey !== undefined) {
        const value = row[props.rowKey];

        if (typeof value === 'string' || typeof value === 'number') {
            return value;
        }
    }

    const record = row as Record<string, unknown>;

    if (
        typeof record.public_id === 'string' ||
        typeof record.public_id === 'number'
    ) {
        return record.public_id;
    }

    if (typeof record.id === 'string' || typeof record.id === 'number') {
        return record.id;
    }

    return index;
}

function getFallbackCellValue(row: T, key: string): string {
    const raw = (row as Record<string, unknown>)[key];

    if (raw === null || raw === undefined || raw === '') {
        return '-';
    }

    if (typeof raw === 'boolean') {
        return raw ? 'Ya' : 'Tidak';
    }

    if (typeof raw === 'string' || typeof raw === 'number') {
        return String(raw);
    }

    return '-';
}

function alignmentClass(align?: DataTableColumn['align']): string {
    if (align === 'right') {
        return 'text-right';
    }

    if (align === 'center') {
        return 'text-center';
    }

    return 'text-left';
}

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="space-y-4">
        <div v-if="$slots.toolbar">
            <slot name="toolbar" />
        </div>

        <EmptyState
            v-if="items.data.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
        >
            <template v-if="$slots['empty-action']" #action>
                <slot name="empty-action" />
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white lg:block"
            >
                <Table>
                    <TableHeader>
                        <TableRow class="hover:bg-transparent">
                            <TableHead
                                v-for="col in columns"
                                :key="col.key"
                                :class="[
                                    alignmentClass(col.align),
                                    col.headerClass,
                                ]"
                            >
                                {{ col.label }}
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody>
                        <TableRow
                            v-for="(row, index) in items.data"
                            :key="resolveRowKey(row, index)"
                        >
                            <TableCell
                                v-for="col in columns"
                                :key="col.key"
                                :class="[alignmentClass(col.align), col.class]"
                            >
                                <slot
                                    :name="`cell-${col.key}`"
                                    :row="row"
                                    :index="index"
                                >
                                    {{ getFallbackCellValue(row, col.key) }}
                                </slot>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="space-y-3 lg:hidden">
                <div
                    v-for="(row, index) in items.data"
                    :key="resolveRowKey(row, index)"
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <slot
                        v-if="$slots['mobile-card']"
                        name="mobile-card"
                        :row="row"
                        :index="index"
                    />

                    <template v-else>
                        <div
                            v-for="col in columns.filter(
                                (item) => !item.hideOnMobile,
                            )"
                            :key="col.key"
                            class="flex items-start justify-between gap-3 text-sm"
                        >
                            <span
                                class="shrink-0 text-xs font-medium text-slate-500"
                            >
                                {{ col.label }}
                            </span>
                            <div
                                class="min-w-0 text-right break-words text-slate-900"
                            >
                                <slot
                                    :name="`cell-${col.key}`"
                                    :row="row"
                                    :index="index"
                                >
                                    {{ getFallbackCellValue(row, col.key) }}
                                </slot>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div
                class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-xs text-slate-600 sm:text-sm">
                    Menampilkan halaman {{ items.meta.current_page }} dari
                    {{ items.meta.last_page }} ({{ items.meta.total }} data)
                </p>

                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                        :disabled="!items.links.prev"
                        @click="goToPage(items.links.prev)"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                        <span>Sebelumnya</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                        :disabled="!items.links.next"
                        @click="goToPage(items.links.next)"
                    >
                        <span>Berikutnya</span>
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </template>
    </div>
</template>
