<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusInventarisIndexProps } from '@/types/pages/Inventaris';

defineProps<PengurusInventarisIndexProps>();
</script>

<template>
    <Head title="Kelola Inventaris & Peminjaman" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">
                Kelola Inventaris & Peminjaman
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Kelola daftar barang inventaris RT serta antrian peminjaman
                warga.
            </p>
        </div>

        <div
            v-if="loans.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada pengajuan peminjaman.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="loan in loans.data"
                :key="loan.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            >
                <div>
                    <p class="font-medium">
                        {{ loan.item_name }} ({{ loan.quantity }} unit)
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ loan.borrower.head_name }} ·
                        {{ loan.start_date }} s.d. {{ loan.end_date }}
                    </p>
                </div>
                <span class="text-xs font-medium uppercase">
                    {{ loan.status }}
                </span>
            </div>
        </div>
    </div>
</template>
