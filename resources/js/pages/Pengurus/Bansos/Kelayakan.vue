<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { PengurusBansosKelayakanProps } from '@/types/pages/Bansos';

defineProps<PengurusBansosKelayakanProps>();
</script>

<template>
    <Head :title="`Kelayakan Bansos — ${program.name}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <Link
                    href="/pengurus/bansos/program"
                    class="text-xs text-emerald-700 underline"
                >
                    Kembali ke Daftar Program
                </Link>
                <h1 class="mt-1 text-xl font-semibold">{{ program.name }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Diusulkan: {{ status_counts.diusulkan }} · Layak:
                    {{ status_counts.layak }} · Tidak Layak:
                    {{ status_counts.tidak_layak }} · Penerima:
                    {{ status_counts.penerima }}
                </p>
            </div>
            <a
                v-if="can.download_report"
                :href="report_url"
                class="text-sm font-medium text-emerald-700 underline"
                target="_blank"
                rel="noopener"
            >
                Unduh Laporan PDF
            </a>
        </div>

        <div
            v-if="entries.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada KK yang tercatat pada program ini.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="entry in entries.data"
                :key="entry.public_id"
                class="flex flex-col gap-1 rounded-md border p-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-medium">
                        {{ entry.head_name }}
                        <span class="text-xs text-muted-foreground">
                            ({{ entry.kk_number_masked }})
                        </span>
                    </p>
                    <span class="text-xs font-medium uppercase">
                        {{ entry.status }}
                    </span>
                </div>
                <p class="text-xs text-muted-foreground">{{ entry.address }}</p>
                <p class="text-xs text-muted-foreground">
                    Kriteria terpenuhi: {{ entry.met_criteria_count }}/{{
                        entry.total_active_criteria
                    }}
                    · Dicatat oleh {{ entry.decided_by_name }}
                </p>
                <p v-if="entry.note" class="mt-1 text-sm">{{ entry.note }}</p>
            </div>
        </div>
    </div>
</template>
