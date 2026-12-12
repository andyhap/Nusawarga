<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusLaporanKasIndexProps } from '@/types/pages/Keuangan';

defineProps<PengurusLaporanKasIndexProps>();
</script>

<template>
    <Head title="Laporan Kas Bulanan" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Laporan Kas Bulanan</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pengajuan dan persetujuan laporan kas bulanan RT 66. Bulan
                berjalan: {{ current_month }}.
            </p>
        </div>

        <div
            v-if="reports.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada laporan kas bulanan.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="report in reports"
                :key="report.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            >
                <div>
                    <p class="font-medium">
                        Periode {{ report.period_month }} ({{ report.status }})
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Saldo akhir: Rp
                        {{
                            report.snapshot.closing_balance.toLocaleString(
                                'id-ID',
                            )
                        }}
                    </p>
                </div>
                <p class="text-xs text-muted-foreground">
                    Diajukan oleh: {{ report.submitted_by_name }}
                </p>
            </div>
        </div>
    </div>
</template>
