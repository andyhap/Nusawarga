<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { IuranIndexProps } from '@/types/pages/Keuangan';

defineProps<IuranIndexProps>();
</script>

<template>
    <Head title="Iuran Saya" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Iuran Saya</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Status pembayaran iuran KK tahun {{ year }} (per
                    {{ current_month }}).
                </p>
            </div>
            <p class="text-sm font-medium">
                <template v-if="summary.is_up_to_date">
                    Tidak ada tunggakan
                </template>
                <template v-else>
                    Tunggakan: {{ summary.total_arrears_months }} bulan (Rp
                    {{ summary.total_arrears_amount.toLocaleString('id-ID') }})
                </template>
            </p>
        </div>

        <div
            v-if="household === null"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Akun belum terhubung dengan data KK.
        </div>

        <div v-else class="flex flex-col gap-4">
            <div
                v-for="type in dues_types"
                :key="type.public_id"
                class="flex flex-col gap-2 rounded-md border p-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-medium">{{ type.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        Tunggakan: {{ type.arrears_months_count }} bulan (Rp
                        {{ type.arrears_amount.toLocaleString('id-ID') }})
                    </p>
                </div>
                <div class="grid grid-cols-3 gap-2 text-xs sm:grid-cols-6">
                    <div
                        v-for="cell in type.months"
                        :key="cell.period_month"
                        class="rounded border p-2"
                    >
                        <p class="font-medium">{{ cell.period_month }}</p>
                        <p class="text-muted-foreground">{{ cell.status }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
