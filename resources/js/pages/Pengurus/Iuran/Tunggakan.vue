<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusIuranTunggakanProps } from '@/types/pages/Keuangan';

defineProps<PengurusIuranTunggakanProps>();
</script>

<template>
    <Head title="Rekap Tunggakan Iuran" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Rekap Tunggakan Iuran</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Per {{ summary.as_of_month }} · KK menunggak:
                    {{ summary.households_with_arrears }} dari
                    {{ summary.total_households }} KK aktif.
                </p>
            </div>
            <p class="text-sm font-medium">
                Total tunggakan: Rp
                {{ summary.total_arrears_amount.toLocaleString('id-ID') }}
            </p>
        </div>

        <div
            v-if="rows.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Tidak ada data KK sesuai filter.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="row in rows.data"
                :key="row.household_public_id"
                class="flex flex-col gap-1 rounded-md border p-4 text-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-medium">
                        {{ row.head_name }}
                        <span class="text-xs text-muted-foreground">
                            — {{ row.address }} (mulai
                            {{ row.billing_start_month }})
                        </span>
                    </p>
                    <p class="font-medium">
                        {{ row.total_arrears_months }} bulan · Rp
                        {{ row.total_arrears_amount.toLocaleString('id-ID') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
