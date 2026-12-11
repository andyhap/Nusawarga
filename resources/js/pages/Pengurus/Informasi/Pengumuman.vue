<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusInformasiPengumumanProps } from '@/types/pages/Informasi';

defineProps<PengurusInformasiPengumumanProps>();
</script>

<template>
    <Head title="Kelola Pengumuman" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-6">
        <h1 class="text-xl font-semibold">Kelola Pengumuman</h1>

        <div
            v-if="announcements.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada pengumuman.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="item in announcements.data"
                :key="item.public_id"
                class="rounded-md border p-4"
            >
                <p class="font-medium">{{ item.title }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Status: {{ item.status }} · Terbit: {{ item.published_at }}
                </p>
            </div>
        </div>
    </div>
</template>
