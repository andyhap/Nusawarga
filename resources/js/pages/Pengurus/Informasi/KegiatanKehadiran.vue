<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { PengurusInformasiKegiatanKehadiranProps } from '@/types/pages/Informasi';

defineProps<PengurusInformasiKegiatanKehadiranProps>();
</script>

<template>
    <Head :title="`Rekap Kehadiran — ${event.title}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-6">
        <Link
            href="/pengurus/kegiatan"
            class="text-sm text-emerald-700 underline"
        >
            Kembali ke Kelola Kegiatan
        </Link>

        <div>
            <h1 class="text-xl font-semibold">
                Rekap Kehadiran: {{ event.title }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Hadir: {{ summary.attending_households }} KK ({{
                    summary.total_headcount
                }}
                orang) · Tidak hadir: {{ summary.not_attending_households }} KK
            </p>
        </div>

        <div
            v-if="rsvps.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada konfirmasi kehadiran.
        </div>

        <div v-else class="flex flex-col gap-2">
            <div
                v-for="row in rsvps"
                :key="row.household_public_id"
                class="rounded-md border p-3 text-sm"
            >
                <p class="font-medium">{{ row.head_name }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ row.address }} ·
                    {{
                        row.attending
                            ? `Hadir (${row.headcount} orang)`
                            : 'Tidak hadir'
                    }}
                </p>
            </div>
        </div>
    </div>
</template>
