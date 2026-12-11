<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusInformasiKontakDaruratProps } from '@/types/pages/Informasi';

defineProps<PengurusInformasiKontakDaruratProps>();
</script>

<template>
    <Head title="Kelola Kontak Darurat" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-6">
        <h1 class="text-xl font-semibold">Kelola Kontak Darurat</h1>

        <div
            v-if="contacts.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada kontak darurat.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="contact in contacts"
                :key="contact.public_id"
                class="rounded-md border p-4"
            >
                <p class="font-medium">{{ contact.name }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ contact.category }} · {{ contact.phone }}
                </p>
            </div>
        </div>
    </div>
</template>
