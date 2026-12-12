<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusPengaduanIndexProps } from '@/types/pages/Pengaduan';

defineProps<PengurusPengaduanIndexProps>();
</script>

<template>
    <Head title="Pengaduan Masuk" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Pengaduan Masuk</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Tindak lanjuti pengaduan warga RT 66.
            </p>
        </div>

        <div
            v-if="complaints.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada pengaduan yang masuk.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="item in complaints.data"
                :key="item.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            >
                <div>
                    <p class="font-medium">{{ item.title }}</p>
                    <p class="text-xs text-muted-foreground">
                        Pelapor: {{ item.reporter.display_name }} ·
                        {{ item.location }}
                    </p>
                </div>
                <span class="text-xs font-medium uppercase">
                    {{ item.status }}
                </span>
            </div>
        </div>
    </div>
</template>
