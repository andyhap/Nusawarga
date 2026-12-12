<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusDashboardProps } from '@/types/pages/Dashboard';

defineProps<PengurusDashboardProps>();
</script>

<template>
    <Head title="Dashboard Ketua RT" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Dashboard Ketua RT</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Ringkasan surat, kas, iuran bulan {{ finance.current_month }},
                dan statistik penduduk.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">
                    Menunggu Persetujuan
                </p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ pending_approvals.total }}
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">Saldo Kas</p>
                <p class="mt-1 text-2xl font-semibold">
                    Rp {{ finance.cash_balance.toLocaleString('id-ID') }}
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">
                    KK Lunas Bulan Berjalan
                </p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ finance.dues_compliance.paid_percentage }}%
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">Total Tunggakan</p>
                <p class="mt-1 text-2xl font-semibold">
                    Rp
                    {{ finance.arrears.total_amount.toLocaleString('id-ID') }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">
                    Total Pengajuan Surat
                </p>
                <p class="mt-1 text-xl font-semibold">
                    {{ documents.status_counts.semua ?? 0 }}
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">KK / Jiwa Aktif</p>
                <p class="mt-1 text-xl font-semibold">
                    {{ statistics.total_households.display }} KK ·
                    {{ statistics.total_residents.display }} jiwa
                </p>
            </div>
        </div>
    </div>
</template>
