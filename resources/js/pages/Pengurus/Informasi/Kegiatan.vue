<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { PengurusInformasiKegiatanProps } from '@/types/pages/Informasi';

defineProps<PengurusInformasiKegiatanProps>();
</script>

<template>
    <Head title="Kelola Kegiatan" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-6">
        <h1 class="text-xl font-semibold">Kelola Kegiatan</h1>

        <div
            v-if="events.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada kegiatan.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="event in events.data"
                :key="event.public_id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4"
            >
                <div>
                    <p class="font-medium">{{ event.title }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ event.starts_at }} · {{ event.location }} · Hadir:
                        {{ event.attending_households_count }} KK ({{
                            event.total_headcount
                        }}
                        orang)
                    </p>
                </div>
                <Link
                    v-if="event.can.view_recap"
                    :href="`/pengurus/kegiatan/${event.public_id}/kehadiran`"
                    class="text-sm font-medium text-emerald-700 underline"
                >
                    Rekap Kehadiran
                </Link>
            </div>
        </div>
    </div>
</template>
