<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { KegiatanShowProps } from '@/types/pages/Informasi';

defineProps<KegiatanShowProps>();
</script>

<template>
    <Head :title="event.title" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4 md:p-6">
        <Link href="/kegiatan" class="text-sm text-emerald-700 underline">
            Kembali ke Daftar Kegiatan
        </Link>

        <div class="rounded-md border p-5">
            <h1 class="text-xl font-semibold">{{ event.title }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ event.starts_at }} – {{ event.ends_at }} ·
                {{ event.location }}
            </p>
            <p v-if="event.description" class="mt-3 text-sm">
                {{ event.description }}
            </p>
            <p class="mt-4 text-xs text-muted-foreground">
                RSVP dibuka: {{ can.rsvp ? 'Ya' : 'Tidak' }} · Maks. orang:
                {{ max_headcount }}
            </p>
        </div>

        <div v-if="documentation" class="rounded-md border p-5">
            <h2 class="text-base font-semibold">Dokumentasi Kegiatan</h2>
            <p v-if="documentation.notes" class="mt-2 text-sm">
                {{ documentation.notes }}
            </p>
            <p class="mt-2 text-xs text-muted-foreground">
                Foto dokumentasi: {{ documentation.photos.length }}
            </p>
        </div>
    </div>
</template>
