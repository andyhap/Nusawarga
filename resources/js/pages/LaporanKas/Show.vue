<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowDownLeft,
    ArrowLeft,
    ArrowUpRight,
    BookOpen,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { DateLabel, Money, MonthLabel, StatusBadge } from '@/components/shared';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatMonthLabel } from '@/lib/format';
import { index as laporanKasIndex } from '@/routes/laporan-kas';
import type { LaporanKasShowProps } from '@/types/pages/Keuangan';

const props = defineProps<LaporanKasShowProps>();

const pageTitle = computed(
    () => `Laporan Kas ${formatMonthLabel(props.report.period_month)}`,
);

const complianceWidth = computed(() => {
    const value = props.report.snapshot.dues_compliance.paid_percentage;

    return Math.min(100, Math.max(0, value));
});

const incomeCategories = computed(() =>
    props.report.snapshot.by_category.filter(
        (category) => category.direction === 'masuk',
    ),
);

const expenseCategories = computed(() =>
    props.report.snapshot.by_category.filter(
        (category) => category.direction === 'keluar',
    ),
);
</script>

<template>
    <Head :title="pageTitle" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div class="space-y-4">
            <div>
                <Link
                    :href="laporanKasIndex().url"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    <span>Kembali ke Laporan Kas</span>
                </Link>
            </div>

            <header class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge module="laporan_kas" status="terbit" />
                </div>
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Laporan Kas
                    <MonthLabel :value="props.report.period_month" />
                </h1>
                <p class="text-sm text-slate-600">
                    Diterbitkan oleh Ketua RT pada
                    <DateLabel
                        :value="props.report.published_at"
                        :show-time="true"
                        class="font-medium text-slate-900"
                    />.
                </p>
            </header>
        </div>

        <section
            aria-label="Ringkasan angka kas bulanan"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
        >
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium text-slate-600">Saldo Awal</p>
                <p class="mt-1 text-lg font-bold text-slate-900">
                    <Money :amount="props.report.snapshot.opening_balance" />
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium text-slate-600">
                    Total Pemasukan
                </p>
                <p class="mt-1 text-lg font-bold text-slate-900">
                    <Money :amount="props.report.snapshot.total_in" />
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium text-slate-600">
                    Total Pengeluaran
                </p>
                <p class="mt-1 text-lg font-bold text-slate-900">
                    <Money :amount="props.report.snapshot.total_out" />
                </p>
            </div>

            <div
                class="flex items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-white p-4"
            >
                <div class="min-w-0">
                    <p class="text-xs font-medium text-[#047857]">
                        Saldo Akhir
                    </p>
                    <p class="mt-1 text-lg font-bold text-[#047857]">
                        <Money
                            :amount="props.report.snapshot.closing_balance"
                        />
                    </p>
                </div>
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                    aria-hidden="true"
                >
                    <Wallet class="size-4" />
                </div>
            </div>
        </section>

        <section
            aria-labelledby="compliance-heading"
            class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5"
        >
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                        aria-hidden="true"
                    >
                        <Users class="size-4" />
                    </div>
                    <div>
                        <h2
                            id="compliance-heading"
                            class="text-sm font-semibold text-slate-900"
                        >
                            % KK Lunas
                        </h2>
                        <p class="text-xs text-slate-600">
                            {{
                                props.report.snapshot.dues_compliance
                                    .paid_households
                            }}
                            dari
                            {{
                                props.report.snapshot.dues_compliance
                                    .eligible_households
                            }}
                            KK aktif
                        </p>
                    </div>
                </div>

                <p class="text-2xl font-bold text-[#047857] tabular-nums">
                    {{ props.report.snapshot.dues_compliance.paid_percentage }}%
                </p>
            </div>

            <div
                role="progressbar"
                :aria-valuenow="
                    props.report.snapshot.dues_compliance.paid_percentage
                "
                aria-valuemin="0"
                aria-valuemax="100"
                aria-label="Persentase KK lunas iuran"
                class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
            >
                <div
                    class="h-full rounded-full bg-[#047857]"
                    :style="{ width: `${complianceWidth}%` }"
                />
            </div>
        </section>

        <section aria-labelledby="by-post-heading" class="space-y-3">
            <div class="flex items-center gap-2">
                <BookOpen class="size-4 text-[#047857]" aria-hidden="true" />
                <h2
                    id="by-post-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Rincian per Pos Kas
                </h2>
            </div>

            <div
                v-if="props.report.snapshot.by_post.length === 0"
                class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-600"
            >
                Tidak ada mutasi kas per pos pada periode ini.
            </div>

            <template v-else>
                <div
                    class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white lg:block"
                >
                    <Table>
                        <TableHeader>
                            <TableRow class="hover:bg-transparent">
                                <TableHead>Pos Kas</TableHead>
                                <TableHead class="text-right">
                                    Pemasukan
                                </TableHead>
                                <TableHead class="text-right">
                                    Pengeluaran
                                </TableHead>
                                <TableHead class="text-right">
                                    Selisih Bersih
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="post in props.report.snapshot.by_post"
                                :key="post.dues_type_public_id ?? post.name"
                            >
                                <TableCell class="font-medium text-slate-900">
                                    {{ post.name }}
                                </TableCell>
                                <TableCell class="text-right text-slate-700">
                                    <Money :amount="post.total_in" />
                                </TableCell>
                                <TableCell class="text-right text-slate-700">
                                    <Money :amount="post.total_out" />
                                </TableCell>
                                <TableCell class="text-right font-semibold">
                                    <Money
                                        :amount="post.net"
                                        :class="
                                            post.net >= 0
                                                ? 'text-[#047857]'
                                                : 'text-red-700'
                                        "
                                    />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <div class="space-y-3 lg:hidden">
                    <div
                        v-for="post in props.report.snapshot.by_post"
                        :key="post.dues_type_public_id ?? post.name"
                        class="space-y-2.5 rounded-2xl border border-slate-200 bg-white p-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ post.name }}
                            </p>
                            <Money
                                :amount="post.net"
                                class="text-sm font-bold"
                                :class="
                                    post.net >= 0
                                        ? 'text-[#047857]'
                                        : 'text-red-700'
                                "
                            />
                        </div>
                        <div
                            class="grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                        >
                            <div>
                                <p class="text-slate-500">Pemasukan</p>
                                <p class="mt-0.5 font-semibold text-slate-900">
                                    <Money :amount="post.total_in" />
                                </p>
                            </div>
                            <div>
                                <p class="text-slate-500">Pengeluaran</p>
                                <p class="mt-0.5 font-semibold text-slate-900">
                                    <Money :amount="post.total_out" />
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </section>

        <section aria-labelledby="by-category-heading" class="space-y-3">
            <h2
                id="by-category-heading"
                class="text-base font-semibold text-slate-900"
            >
                Rincian per Kategori
            </h2>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#ECFDF5] text-[#047857]"
                            aria-hidden="true"
                        >
                            <ArrowDownLeft class="size-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Pemasukan
                        </h3>
                    </div>

                    <p
                        v-if="incomeCategories.length === 0"
                        class="text-sm text-slate-500"
                    >
                        Tidak ada pemasukan pada periode ini.
                    </p>
                    <ul v-else class="space-y-2 text-sm">
                        <li
                            v-for="cat in incomeCategories"
                            :key="cat.category_public_id ?? cat.name"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5"
                        >
                            <span class="min-w-0 font-medium text-slate-900">
                                {{ cat.name }}
                            </span>
                            <Money
                                :amount="cat.total"
                                class="shrink-0 font-semibold text-[#047857]"
                            />
                        </li>
                    </ul>
                </div>

                <div
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-700"
                            aria-hidden="true"
                        >
                            <ArrowUpRight class="size-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Pengeluaran
                        </h3>
                    </div>

                    <p
                        v-if="expenseCategories.length === 0"
                        class="text-sm text-slate-500"
                    >
                        Tidak ada pengeluaran pada periode ini.
                    </p>
                    <ul v-else class="space-y-2 text-sm">
                        <li
                            v-for="cat in expenseCategories"
                            :key="cat.category_public_id ?? cat.name"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5"
                        >
                            <span class="min-w-0 font-medium text-slate-900">
                                {{ cat.name }}
                            </span>
                            <Money
                                :amount="cat.total"
                                class="shrink-0 font-semibold text-red-700"
                            />
                        </li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</template>
