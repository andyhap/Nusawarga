<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengaduanShowProps } from '@/types/pages/Pengaduan';

defineProps<PengaduanShowProps>();
</script>

<template>
    <Head :title="complaint.title" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">{{ complaint.title }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ complaint.category }} · {{ complaint.location }} ·
                {{ complaint.status }}
            </p>
        </div>

        <p class="text-sm whitespace-pre-line">{{ complaint.description }}</p>

        <div v-if="complaint.updates.length > 0" class="flex flex-col gap-3">
            <div
                v-for="update in complaint.updates"
                :key="update.public_id"
                class="rounded-md border p-4 text-sm"
            >
                <p class="font-medium">
                    {{ update.actor_label }} · {{ update.to_status }}
                </p>
                <p class="mt-1 text-muted-foreground">{{ update.response }}</p>
            </div>
        </div>
    </div>
</template>
