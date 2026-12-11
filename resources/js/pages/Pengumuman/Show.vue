<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { PengumumanShowProps } from '@/types/pages/Informasi';

defineProps<PengumumanShowProps>();
</script>

<template>
    <Head :title="announcement.title" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4 md:p-6">
        <Link href="/" class="text-sm text-emerald-700 underline">
            Kembali ke Beranda
        </Link>

        <article class="rounded-md border p-5">
            <h1 class="text-xl font-semibold">{{ announcement.title }}</h1>
            <p class="mt-1 text-xs text-muted-foreground">
                Diterbitkan: {{ announcement.published_at }}
            </p>
            <img
                v-if="announcement.image_url"
                :src="announcement.image_url"
                :alt="announcement.title"
                loading="lazy"
                class="mt-4 max-h-96 w-full rounded object-cover"
            />
            <div class="mt-4 text-sm">{{ announcement.body_html }}</div>
        </article>
    </div>
</template>
