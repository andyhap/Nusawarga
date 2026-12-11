<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusIuranPembayaranProps } from '@/types/pages/Keuangan';

defineProps<PengurusIuranPembayaranProps>();
</script>

<template>
    <Head title="Pembayaran Iuran" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Pembayaran Iuran</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pencatatan pembayaran iuran bulanan, keringanan, dan riwayat
                    transaksi. Bulan berjalan: {{ current_month }}.
                </p>
            </div>
            <p class="text-sm text-muted-foreground">
                Total entri: {{ payments.meta.total }}
            </p>
        </div>

        <div
            v-if="payments.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada catatan pembayaran iuran.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="payment in payments.data"
                :key="payment.public_id"
                class="flex flex-col gap-1 rounded-md border p-4 text-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-medium">
                        {{ payment.household_head_name }} —
                        {{ payment.dues_type_name }} ({{
                            payment.period_month
                        }})
                    </p>
                    <p class="font-medium">
                        Rp {{ payment.amount.toLocaleString('id-ID') }} ·
                        {{ payment.kind }} · {{ payment.status }}
                    </p>
                </div>
                <p class="text-xs text-muted-foreground">
                    Tanggal bayar: {{ payment.paid_on }} · Metode:
                    {{ payment.method }} · Pencatat:
                    {{ payment.recorded_by_name }}
                    <span v-if="payment.is_self_household">
                        · [KK sendiri]
                    </span>
                </p>
            </div>
        </div>
    </div>
</template>
