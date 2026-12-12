<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusKasIndexProps } from '@/types/pages/Keuangan';

defineProps<PengurusKasIndexProps>();
</script>

<template>
    <Head title="Buku Kas" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Buku Kas</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Periode {{ month_summary.month }} ·
                    {{ month_summary.is_locked ? 'Terkunci' : 'Terbuka' }}
                </p>
            </div>
            <p class="text-sm font-medium">
                Saldo Total: Rp
                {{ balances.total_balance.toLocaleString('id-ID') }}
            </p>
        </div>

        <div
            v-if="entries.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada entri kas pada periode ini.
        </div>

        <div v-else class="flex flex-col gap-2">
            <div
                v-for="entry in entries.data"
                :key="entry.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
            >
                <div>
                    <p class="font-medium">{{ entry.description }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ entry.entry_date }} · {{ entry.post_name }} ·
                        {{ entry.source }}
                    </p>
                </div>
                <p class="font-medium">
                    {{ entry.direction === 'masuk' ? '+' : '-' }}Rp
                    {{ entry.amount.toLocaleString('id-ID') }}
                </p>
            </div>
        </div>
    </div>
</template>
