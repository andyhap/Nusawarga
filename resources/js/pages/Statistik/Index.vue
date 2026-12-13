<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ShieldCheck, Users } from '@lucide/vue';
import { computed } from 'vue';
import { DateLabel } from '@/components/shared';
import StatBarChart from '@/components/shared/StatBarChart.vue';
import type { StatistikIndexProps } from '@/types/pages/Informasi';

const props = defineProps<StatistikIndexProps>();

const page = usePage();

const rtLabel = computed(
    () => page.props.app?.rt_label ?? 'RT 66 Sangatta Utara',
);
</script>

<template>
    <Head title="Statistik Penduduk" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Statistik Penduduk
                </h1>
                <p class="text-sm text-slate-600">
                    Ringkasan agregat penduduk aktif {{ rtLabel }}.
                </p>
            </div>

            <p class="text-xs text-slate-600 sm:text-sm">
                Diperbarui:
                <DateLabel
                    :value="props.statistics.generated_at"
                    show-time
                    class="font-medium text-slate-800"
                />
            </p>
        </header>

        <div
            role="note"
            class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-[#ECFDF5] p-4 text-sm text-[#065F46]"
        >
            <ShieldCheck
                class="mt-0.5 size-5 shrink-0 text-[#047857]"
                aria-hidden="true"
            />
            <p class="min-w-0 flex-1 leading-relaxed">
                Demi melindungi privasi warga, kategori dengan jumlah di bawah
                {{ props.statistics.suppression_threshold }} ditampilkan sebagai
                &lt; {{ props.statistics.suppression_threshold }} tanpa daftar
                nama individu.
            </p>
        </div>

        <section
            aria-label="Ringkasan jumlah penduduk"
            class="grid gap-4 sm:grid-cols-3"
        >
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Jumlah KK Aktif
                    </p>
                    <span
                        v-if="props.statistics.total_households.is_suppressed"
                        class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                    >
                        Disamarkan
                    </span>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-[#047857] tabular-nums"
                >
                    {{ props.statistics.total_households.display }}
                </p>
                <p class="mt-1 text-xs text-slate-600">
                    Kartu Keluarga berstatus aktif
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Jumlah Jiwa Aktif
                    </p>
                    <span
                        v-if="props.statistics.total_residents.is_suppressed"
                        class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                    >
                        Disamarkan
                    </span>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-[#047857] tabular-nums"
                >
                    {{ props.statistics.total_residents.display }}
                </p>
                <p class="mt-1 text-xs text-slate-600">
                    Warga tercatat aktif di RT
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center gap-2">
                    <Users
                        class="size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Status Kependudukan
                    </p>
                </div>

                <dl class="mt-3 space-y-2">
                    <div
                        v-for="item in props.statistics.residency"
                        :key="item.key"
                        class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2"
                    >
                        <dt
                            class="min-w-0 text-xs font-medium text-slate-700 sm:text-sm"
                        >
                            {{ item.label }}
                        </dt>
                        <dd class="flex shrink-0 items-center gap-1.5">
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
            </div>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-12">
            <StatBarChart
                title="Komposisi Jenis Kelamin"
                subtitle="Sebaran penduduk aktif menurut jenis kelamin."
                :items="props.statistics.gender"
                class="lg:col-span-5"
            />

            <StatBarChart
                title="Kelompok Umur"
                subtitle="Sebaran penduduk aktif berdasarkan rentang usia saat ini."
                :items="props.statistics.age_groups"
                class="lg:col-span-7"
            />
        </div>
    </div>
</template>
