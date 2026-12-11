<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { StatistikIndexProps } from '@/types/pages/Informasi';

defineProps<StatistikIndexProps>();
</script>

<template>
    <Head title="Statistik Penduduk" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Statistik Penduduk RT 66</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Data agregat penduduk aktif. Kategori berisi 1–2 orang
                ditampilkan sebagai &lt;3.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">Jumlah KK Aktif</p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ statistics.total_households.display }}
                </p>
            </div>
            <div class="rounded-md border p-4">
                <p class="text-xs text-muted-foreground">Jumlah Jiwa Aktif</p>
                <p class="mt-1 text-2xl font-semibold">
                    {{ statistics.total_residents.display }}
                </p>
            </div>
        </div>
    </div>
</template>
