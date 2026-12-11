<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { PengurusBansosProgramProps } from '@/types/pages/Bansos';

defineProps<PengurusBansosProgramProps>();
</script>

<template>
    <Head title="Program Bansos" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Program Bansos</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Daftar program bantuan sosial dan kriteria kelayakan.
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
            v-if="programs.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada program bansos terdaftar.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="program in programs"
                :key="program.public_id"
                class="flex flex-col gap-2 rounded-md border p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ program.name }}
                            <span class="text-xs text-muted-foreground">
                                ({{ program.is_active ? 'Aktif' : 'Nonaktif' }})
                            </span>
                        </p>
                        <p
                            v-if="program.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ program.description }}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Kriteria aktif:
                            {{ program.active_criteria_count }} · Total KK:
                            {{ program.status_counts.total }} (Diusulkan:
                            {{ program.status_counts.diusulkan }}, Layak:
                            {{ program.status_counts.layak }}, Tidak Layak:
                            {{ program.status_counts.tidak_layak }}, Penerima:
                            {{ program.status_counts.penerima }})
                        </p>
                    </div>
                    <Link
                        v-if="program.can.view_eligibility"
                        :href="`/pengurus/bansos/program/${program.public_id}`"
                        class="text-sm font-medium text-emerald-700 underline"
                    >
                        Kelola Kelayakan
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
