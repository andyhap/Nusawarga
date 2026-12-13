<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileBarChart } from '@lucide/vue';
import {
    DataTable,
    DateLabel,
    EmptyState,
    Money,
    MonthLabel,
    StatusBadge,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import { show as showCashReport } from '@/routes/laporan-kas';
import type { LaporanKasIndexProps } from '@/types/pages/Keuangan';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<LaporanKasIndexProps>();

const columns: DataTableColumn[] = [
    {
        key: 'period_month',
        label: 'Periode',
        class: 'w-[18%] align-top whitespace-nowrap',
    },
    {
        key: 'opening_balance',
        label: 'Saldo Awal',
        align: 'right',
        class: 'w-[13%] align-top whitespace-nowrap',
    },
    {
        key: 'total_in',
        label: 'Pemasukan',
        align: 'right',
        class: 'w-[13%] align-top whitespace-nowrap',
    },
    {
        key: 'total_out',
        label: 'Pengeluaran',
        align: 'right',
        class: 'w-[13%] align-top whitespace-nowrap',
    },
    {
        key: 'closing_balance',
        label: 'Saldo Akhir',
        align: 'right',
        class: 'w-[14%] align-top whitespace-nowrap',
    },
    {
        key: 'paid_percentage',
        label: '% KK Lunas',
        align: 'right',
        class: 'w-[10%] align-top whitespace-nowrap',
    },
    {
        key: 'published_at',
        label: 'Diterbitkan',
        class: 'w-[11%] align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'w-[8%] align-top whitespace-nowrap',
    },
];
</script>

<template>
    <Head title="Laporan Kas" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Laporan Kas {{ rtLabel }}
            </h1>
            <p class="text-sm text-slate-600">
                Laporan keuangan bulanan resmi yang telah diperiksa dan
                disetujui oleh Ketua RT.
            </p>
        </header>

        <EmptyState
            v-if="props.reports.data.length === 0"
            :icon="FileBarChart"
            title="Belum ada laporan kas yang diterbitkan"
            description="Laporan kas bulanan akan tampil di sini setelah diajukan oleh Bendahara dan disetujui oleh Ketua RT."
        />

        <DataTable
            v-else
            :items="props.reports"
            :columns="columns"
            row-key="public_id"
            empty-title="Belum ada laporan kas yang diterbitkan"
            empty-description="Laporan kas bulanan akan tampil di sini setelah disetujui oleh Ketua RT."
        >
            <template #cell-period_month="{ row }">
                <div class="flex flex-wrap items-center gap-2">
                    <MonthLabel
                        :value="row.period_month"
                        class="font-semibold text-slate-900"
                    />
                    <StatusBadge module="laporan_kas" status="terbit" />
                </div>
            </template>

            <template #cell-opening_balance="{ row }">
                <Money
                    :amount="row.opening_balance"
                    class="text-sm text-slate-700"
                />
            </template>

            <template #cell-total_in="{ row }">
                <Money :amount="row.total_in" class="text-sm text-slate-700" />
            </template>

            <template #cell-total_out="{ row }">
                <Money :amount="row.total_out" class="text-sm text-slate-700" />
            </template>

            <template #cell-closing_balance="{ row }">
                <Money
                    :amount="row.closing_balance"
                    class="text-sm font-bold text-[#047857]"
                />
            </template>

            <template #cell-paid_percentage="{ row }">
                <span class="text-sm font-semibold text-slate-900 tabular-nums">
                    {{ row.paid_percentage }}%
                </span>
            </template>

            <template #cell-published_at="{ row }">
                <DateLabel
                    :value="row.published_at"
                    class="text-xs text-slate-600"
                />
            </template>

            <template #cell-actions="{ row }">
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 px-3"
                >
                    <Link :href="showCashReport(row.period_month).url">
                        Lihat Rincian
                    </Link>
                </Button>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">
                                    <MonthLabel :value="row.period_month" />
                                </h2>
                                <StatusBadge
                                    module="laporan_kas"
                                    status="terbit"
                                />
                            </div>
                            <p class="text-xs text-slate-600">
                                Diterbitkan:
                                <DateLabel :value="row.published_at" />
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-semibold text-[#047857] tabular-nums"
                        >
                            {{ row.paid_percentage }}% KK Lunas
                        </span>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-2.5 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                    >
                        <div class="min-w-0">
                            <p class="text-slate-500">Saldo Awal</p>
                            <p class="mt-0.5 font-semibold text-slate-900">
                                <Money :amount="row.opening_balance" />
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Saldo Akhir</p>
                            <p class="mt-0.5 font-bold text-[#047857]">
                                <Money :amount="row.closing_balance" />
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Pemasukan</p>
                            <p class="mt-0.5 font-semibold text-slate-900">
                                <Money :amount="row.total_in" />
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-slate-500">Pengeluaran</p>
                            <p class="mt-0.5 font-semibold text-slate-900">
                                <Money :amount="row.total_out" />
                            </p>
                        </div>
                    </div>

                    <Button
                        as-child
                        class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    >
                        <Link :href="showCashReport(row.period_month).url">
                            Lihat Rincian
                        </Link>
                    </Button>
                </div>
            </template>
        </DataTable>
    </div>
</template>
