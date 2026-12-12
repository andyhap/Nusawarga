<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { InventarisIndexProps } from '@/types/pages/Inventaris';

defineProps<InventarisIndexProps>();
</script>

<template>
    <Head title="Inventaris RT" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Inventaris RT</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Cek ketersediaan barang RT 66 dan kelola pengajuan peminjaman
                Anda.
            </p>
        </div>

        <div
            v-if="items.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada barang inventaris yang tersedia.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="item in items.data"
                :key="item.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            >
                <div>
                    <p class="font-medium">{{ item.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        Tersedia {{ item.available_units }} dari
                        {{ item.total_units }} unit · {{ item.condition }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
