<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    Coins,
    FileBarChart,
    FileCheck,
    FileText,
    Home,
    Users,
    Wallet,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { DateLabel, Money, MonthLabel, StatusBadge } from '@/components/shared';
import StatBarChart from '@/components/shared/StatBarChart.vue';
import type { PengurusDashboardProps } from '@/types/pages/Dashboard';

interface PendingApprovalItem {
    key: 'documents' | 'dues_rates' | 'cash_reports';
    title: string;
    description: string;
    actionLabel: string;
    href: string;
    count: number;
    icon: LucideIcon;
}

const DOCUMENT_STATUSES = [
    'diajukan',
    'perlu_perbaikan',
    'diverifikasi',
    'disetujui',
    'dicetak',
    'siap_diambil',
    'diambil',
    'ditolak',
] as const;

const props = defineProps<PengurusDashboardProps>();

const activePendingItems = computed<PendingApprovalItem[]>(() => {
    const items: PendingApprovalItem[] = [
        {
            key: 'documents',
            title: 'Surat Menunggu Persetujuan',
            description:
                'Pengajuan sudah diverifikasi Sekretaris dan siap disetujui.',
            actionLabel: 'Tinjau Surat',
            href: '/pengurus/surat?status=diverifikasi',
            count: props.pending_approvals.documents,
            icon: FileCheck,
        },
        {
            key: 'dues_rates',
            title: 'Usulan Tarif Iuran',
            description:
                'Draf perubahan atau tarif iuran baru menunggu keputusan Anda.',
            actionLabel: 'Tinjau Tarif',
            href: '/pengurus/iuran/jenis',
            count: props.pending_approvals.dues_rates,
            icon: Coins,
        },
        {
            key: 'cash_reports',
            title: 'Laporan Kas Bulanan',
            description:
                'Laporan kas yang diajukan Bendahara menunggu persetujuan.',
            actionLabel: 'Tinjau Laporan',
            href: '/pengurus/laporan-kas',
            count: props.pending_approvals.cash_reports,
            icon: FileBarChart,
        },
    ];

    return items.filter((item) => item.count > 0);
});

const hasSuppressedPopulationTotals = computed(
    () =>
        props.statistics.total_households.is_suppressed ||
        props.statistics.total_residents.is_suppressed,
);
</script>

<template>
    <Head title="Dashboard Ketua RT" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Dashboard Ketua RT
                </h1>
                <p class="text-sm text-slate-600">
                    Ringkasan persetujuan, pengajuan surat, keuangan bulan
                    <MonthLabel
                        :value="props.finance.current_month"
                        class="font-medium text-slate-800"
                    />, dan statistik penduduk aktif.
                </p>
            </div>

            <p
                class="text-xs text-slate-600 sm:shrink-0 sm:text-right sm:text-sm"
            >
                Statistik diperbarui:
                <DateLabel
                    :value="props.statistics.generated_at"
                    show-time
                    class="font-medium text-slate-800"
                />
            </p>
        </header>

        <section aria-label="Persetujuan Ketua">
            <div
                v-if="props.pending_approvals.total > 0"
                class="space-y-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-900"
                        aria-hidden="true"
                    >
                        <Clock class="size-5" />
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <h2
                            class="text-base font-semibold text-slate-900 sm:text-lg"
                        >
                            Perlu Persetujuan Ketua
                        </h2>
                        <p class="text-sm text-amber-900">
                            Ada
                            <span class="font-semibold tabular-nums">{{
                                props.pending_approvals.total
                            }}</span>
                            item menunggu keputusan Anda agar layanan warga
                            terus berjalan.
                        </p>
                    </div>
                </div>

                <div
                    v-if="activePendingItems.length > 0"
                    class="grid grid-cols-1 gap-3 sm:grid-cols-[repeat(auto-fit,minmax(210px,1fr))]"
                >
                    <Link
                        v-for="item in activePendingItems"
                        :key="item.key"
                        :href="item.href"
                        class="group flex min-h-11 min-w-0 flex-col justify-between gap-3 rounded-xl border border-amber-200 bg-white p-4 transition-colors hover:border-[#047857] hover:bg-[#ECFDF5]/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#ECFDF5]"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <div
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-900"
                                    aria-hidden="true"
                                >
                                    <component :is="item.icon" class="size-4" />
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <p
                                        class="text-sm font-semibold text-slate-900"
                                    >
                                        {{ item.title }}
                                    </p>
                                    <p
                                        class="text-xs leading-relaxed text-slate-600"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 px-2.5 text-sm font-bold text-amber-950 tabular-nums"
                            >
                                {{ item.count }}
                            </span>
                        </div>

                        <span
                            class="text-xs font-semibold text-[#047857] group-hover:text-[#065F46]"
                        >
                            {{ item.actionLabel }}
                        </span>
                    </Link>
                </div>
            </div>

            <div
                v-else
                role="status"
                class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-[#ECFDF5] p-4 sm:p-5"
            >
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-[#047857]"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-0.5">
                    <h2
                        class="text-sm font-semibold text-[#065F46] sm:text-base"
                    >
                        Semua persetujuan telah diselesaikan
                    </h2>
                    <p
                        class="text-xs leading-relaxed text-[#065F46] sm:text-sm"
                    >
                        Tidak ada surat diverifikasi, usulan tarif iuran, maupun
                        laporan kas bulanan yang menunggu keputusan Anda.
                    </p>
                </div>
            </div>
        </section>

        <section aria-label="Metrik utama keuangan dan penduduk">
            <h2 class="sr-only">Ringkasan Keuangan dan Penduduk</h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article
                    class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-medium text-slate-600">
                                Saldo Kas Saat Ini
                            </h3>
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                                aria-hidden="true"
                            >
                                <Wallet class="size-4" />
                            </div>
                        </div>

                        <p
                            class="text-2xl font-bold tracking-tight break-words text-slate-900"
                        >
                            <Money :amount="props.finance.cash_balance" />
                        </p>

                        <div
                            v-if="props.finance.cash_by_post.length > 0"
                            class="flex flex-wrap gap-1.5"
                        >
                            <span
                                v-for="post in props.finance.cash_by_post"
                                :key="post.dues_type_public_id ?? 'umum'"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700"
                            >
                                <span class="truncate font-medium">{{
                                    post.name
                                }}</span>
                                <Money
                                    :amount="post.balance"
                                    class="shrink-0 font-semibold text-slate-900"
                                />
                            </span>
                        </div>
                        <p v-else class="text-xs text-slate-600">
                            Belum ada pos saldo kas tercatat.
                        </p>
                    </div>

                    <Link
                        href="/pengurus/kas"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60"
                    >
                        Lihat Buku Kas
                    </Link>
                </article>

                <article
                    class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-medium text-slate-600">
                                % KK Lunas (<MonthLabel
                                    :value="props.finance.current_month"
                                />)
                            </h3>
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                                aria-hidden="true"
                            >
                                <CheckCircle2 class="size-4" />
                            </div>
                        </div>

                        <p
                            class="text-3xl font-bold tracking-tight text-[#047857] tabular-nums"
                        >
                            {{ props.finance.dues_compliance.paid_percentage }}%
                        </p>

                        <p class="text-xs leading-relaxed text-slate-600">
                            <span
                                class="font-semibold text-slate-800 tabular-nums"
                                >{{
                                    props.finance.dues_compliance
                                        .paid_households
                                }}</span
                            >
                            dari
                            <span
                                class="font-semibold text-slate-800 tabular-nums"
                                >{{
                                    props.finance.dues_compliance
                                        .eligible_households
                                }}</span
                            >
                            KK lunas bulan berjalan
                        </p>
                    </div>

                    <Link
                        href="/pengurus/iuran/tunggakan"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60"
                    >
                        Lihat Rekap Iuran
                    </Link>
                </article>

                <article
                    class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-medium text-slate-600">
                                Total Tunggakan
                            </h3>
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                                :class="
                                    props.finance.arrears.total_amount > 0
                                        ? 'bg-amber-100 text-amber-900'
                                        : 'bg-[#ECFDF5] text-[#047857]'
                                "
                                aria-hidden="true"
                            >
                                <AlertCircle class="size-4" />
                            </div>
                        </div>

                        <p
                            class="text-2xl font-bold tracking-tight break-words text-slate-900"
                        >
                            <Money
                                :amount="props.finance.arrears.total_amount"
                            />
                        </p>

                        <p class="text-xs leading-relaxed text-slate-600">
                            <span
                                class="font-semibold text-slate-800 tabular-nums"
                                >{{
                                    props.finance.arrears
                                        .households_with_arrears
                                }}</span
                            >
                            KK (<span class="tabular-nums">{{
                                props.finance.arrears.total_months
                            }}</span>
                            bulan hingga
                            <MonthLabel
                                :value="props.finance.arrears.as_of_month"
                            />)
                        </p>
                    </div>

                    <Link
                        href="/pengurus/iuran/tunggakan"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60"
                    >
                        Tinjau Tunggakan
                    </Link>
                </article>

                <article
                    class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-medium text-slate-600">
                                Penduduk Aktif
                            </h3>
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"
                                aria-hidden="true"
                            >
                                <Users class="size-4" />
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap items-baseline gap-x-2.5 gap-y-1"
                        >
                            <p
                                class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                            >
                                {{ props.statistics.total_households.display }}
                                <span
                                    class="text-sm font-semibold text-slate-600"
                                    >KK</span
                                >
                            </p>
                            <span class="text-slate-300" aria-hidden="true"
                                >/</span
                            >
                            <p
                                class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                            >
                                {{ props.statistics.total_residents.display }}
                                <span
                                    class="text-sm font-semibold text-slate-600"
                                    >jiwa</span
                                >
                            </p>
                        </div>

                        <p class="text-xs leading-relaxed text-slate-600">
                            <template v-if="hasSuppressedPopulationTotals">
                                Nilai di bawah
                                {{ props.statistics.suppression_threshold }}
                                disamarkan demi privasi warga.
                            </template>
                            <template v-else>
                                Kartu Keluarga dan warga berstatus aktif di RT.
                            </template>
                        </p>
                    </div>

                    <Link
                        href="/pengurus/kk"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60"
                    >
                        Lihat Daftar KK
                    </Link>
                </article>
            </div>
        </section>

        <section
            aria-label="Ringkasan pengajuan surat per status"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"
                        aria-hidden="true"
                    >
                        <FileText class="size-4" />
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <h2
                            class="text-base font-semibold text-slate-900 sm:text-lg"
                        >
                            Ringkasan Pengajuan Surat
                        </h2>
                        <p class="text-xs text-slate-600 sm:text-sm">
                            Total
                            <span
                                class="font-semibold text-slate-800 tabular-nums"
                                >{{
                                    props.documents.status_counts.semua ?? 0
                                }}</span
                            >
                            pengajuan surat tercatat. Pilih status untuk membuka
                            antrian terkait.
                        </p>
                    </div>
                </div>

                <Link
                    href="/pengurus/surat"
                    class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60 sm:w-auto"
                >
                    Lihat Semua Surat
                </Link>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <Link
                    v-for="status in DOCUMENT_STATUSES"
                    :key="status"
                    :href="`/pengurus/surat?status=${status}`"
                    class="flex min-h-11 min-w-0 flex-col justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-3 transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5]/60 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#ECFDF5] sm:p-4"
                >
                    <div>
                        <StatusBadge module="surat" :status="status" />
                    </div>
                    <p
                        class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                    >
                        {{ props.documents.status_counts[status] ?? 0 }}
                    </p>
                </Link>
            </div>
        </section>

        <section aria-label="Ringkasan statistik penduduk" class="space-y-4">
            <div
                class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6"
            >
                <div class="min-w-0 space-y-0.5">
                    <h2
                        class="text-base font-semibold text-slate-900 sm:text-lg"
                    >
                        Ringkasan Statistik Penduduk
                    </h2>
                    <p
                        class="text-xs leading-relaxed text-slate-600 sm:text-sm"
                    >
                        Kategori dengan jumlah di bawah
                        {{ props.statistics.suppression_threshold }} disamarkan
                        (&lt;{{ props.statistics.suppression_threshold }}) demi
                        privasi warga.
                    </p>
                </div>

                <Link
                    href="/statistik"
                    class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-[#047857] transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none active:bg-[#D1FAE5]/60 sm:w-auto"
                >
                    Buka Statistik Lengkap
                </Link>
            </div>

            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
                <div
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:col-span-5 lg:grid-cols-1"
                >
                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h2
                                    class="text-base font-semibold text-slate-900 sm:text-lg"
                                >
                                    Komposisi Domisili
                                </h2>
                                <p
                                    class="text-xs leading-relaxed text-slate-600 sm:text-sm"
                                >
                                    Sebaran penduduk aktif menurut status
                                    kependudukan.
                                </p>
                            </div>
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#047857]"
                                aria-hidden="true"
                            >
                                <Home class="size-4" />
                            </div>
                        </div>

                        <p
                            v-if="props.statistics.residency.length === 0"
                            class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600"
                        >
                            Belum ada data domisili untuk ditampilkan.
                        </p>

                        <dl v-else class="mt-4 space-y-2.5">
                            <div
                                v-for="item in props.statistics.residency"
                                :key="item.key"
                                class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5"
                            >
                                <dt
                                    class="min-w-0 text-sm font-medium text-slate-800"
                                >
                                    {{ item.label }}
                                </dt>
                                <dd class="flex shrink-0 items-center gap-2">
                                    <span
                                        v-if="item.is_suppressed"
                                        class="inline-flex items-center rounded-full border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                    >
                                        Disamarkan
                                    </span>
                                    <span
                                        class="text-sm font-bold tabular-nums sm:text-base"
                                        :class="
                                            item.is_suppressed
                                                ? 'text-slate-700'
                                                : 'text-[#047857]'
                                        "
                                    >
                                        {{ item.display }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <StatBarChart
                        title="Komposisi Jenis Kelamin"
                        subtitle="Sebaran penduduk aktif menurut jenis kelamin."
                        :items="props.statistics.gender"
                    />
                </div>

                <StatBarChart
                    title="Kelompok Umur"
                    subtitle="Sebaran penduduk aktif berdasarkan rentang usia saat ini."
                    :items="props.statistics.age_groups"
                    class="lg:col-span-7"
                />
            </div>
        </section>
    </div>
</template>
