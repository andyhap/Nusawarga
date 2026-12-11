<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { KegiatanIndexProps } from '@/types/pages/Informasi';

defineProps<KegiatanIndexProps>();
</script>

<template>
    <Head title="Kegiatan Warga" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Kegiatan Warga</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Kalender bulan {{ filters.month }} ({{ calendar_events.length }}
                kegiatan).
            </p>
        </div>

        <div
            v-if="events.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada kegiatan pada filter ini.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="event in events.data"
                :key="event.public_id"
                class="rounded-md border p-4"
            >
                <Link
                    :href="`/kegiatan/${event.public_id}`"
                    class="font-medium text-emerald-700 underline"
                >
                    {{ event.title }}
                </Link>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ event.starts_at }} · {{ event.location }}
                </p>
            </div>
        </div>
    </div>
</template>
