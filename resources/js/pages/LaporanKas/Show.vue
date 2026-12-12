<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { LaporanKasShowProps } from '@/types/pages/Keuangan';

defineProps<LaporanKasShowProps>();
</script>

<template>
    <Head :title="`Laporan Kas ${report.period_month}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">
                Laporan Kas {{ report.period_month }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Saldo awal: Rp
                {{ report.snapshot.opening_balance.toLocaleString('id-ID') }} ·
                Pemasukan: Rp
                {{ report.snapshot.total_in.toLocaleString('id-ID') }} ·
                Pengeluaran: Rp
                {{ report.snapshot.total_out.toLocaleString('id-ID') }} · Saldo
                akhir: Rp
                {{ report.snapshot.closing_balance.toLocaleString('id-ID') }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                KK lunas bulan ini:
                {{ report.snapshot.dues_compliance.paid_percentage }}%
            </p>
        </div>
    </div>
</template>
