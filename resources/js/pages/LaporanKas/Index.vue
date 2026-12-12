<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { LaporanKasIndexProps } from '@/types/pages/Keuangan';

defineProps<LaporanKasIndexProps>();
</script>

<template>
    <Head title="Laporan Kas" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Laporan Kas RT 66</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Laporan keuangan bulanan yang telah disetujui Ketua RT.
            </p>
        </div>

        <div
            v-if="reports.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada laporan kas yang diterbitkan.
        </div>

        <div v-else class="flex flex-col gap-3">
            <Link
                v-for="report in reports.data"
                :key="report.public_id"
                :href="`/laporan-kas/${report.period_month}`"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            >
                <p class="font-medium">Periode {{ report.period_month }}</p>
                <p class="text-muted-foreground">
                    Saldo akhir: Rp
                    {{ report.closing_balance.toLocaleString('id-ID') }} · KK
                    lunas: {{ report.paid_percentage }}%
                </p>
            </Link>
        </div>
    </div>
</template>
