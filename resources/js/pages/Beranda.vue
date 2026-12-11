<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { BerandaProps } from '@/types/pages/Informasi';

defineProps<BerandaProps>();
</script>

<template>
    <Head title="Beranda" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Beranda RT 66</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pengumuman terbaru dan jadwal kegiatan warga.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">
                    Surat perlu perhatian
                </p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ summary.document_attention_count }}
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">Kegiatan mendatang</p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ summary.upcoming_events_count }}
                </p>
            </div>
        </div>

        <div class="flex flex-col gap-3">
            <h2 class="text-base font-semibold">Pengumuman</h2>
            <div
                v-if="announcements.data.length === 0"
                class="rounded-md border p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada pengumuman aktif.
            </div>
            <div
                v-for="item in announcements.data"
                :key="item.public_id"
                class="rounded-md border p-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Link
                        :href="`/pengumuman/${item.public_id}`"
                        class="font-medium text-emerald-700 underline"
                    >
                        {{ item.title }}
                    </Link>
                    <span
                        v-if="item.is_pinned"
                        class="text-xs font-medium text-emerald-700"
                    >
                        Disematkan
                    </span>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ item.excerpt }}
                </p>
            </div>
        </div>
    </div>
</template>
