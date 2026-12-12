<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { InventarisShowProps } from '@/types/pages/Inventaris';

defineProps<InventarisShowProps>();
</script>

<template>
    <Head :title="item.name" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">{{ item.name }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Tersedia {{ item.available_units }} dari
                {{ item.total_units }} unit ({{ filters.start_date }} s.d.
                {{ filters.end_date }}).
            </p>
        </div>

        <div v-if="item.description" class="rounded-md border p-4 text-sm">
            {{ item.description }}
        </div>
    </div>
</template>
