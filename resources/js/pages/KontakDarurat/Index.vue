<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { KontakDaruratIndexProps } from '@/types/pages/Informasi';

defineProps<KontakDaruratIndexProps>();
</script>

<template>
    <Head title="Kontak Darurat" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4 md:p-6">
        <h1 class="text-xl font-semibold">Kontak Darurat</h1>

        <div
            v-if="contacts.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada kontak darurat terdaftar.
        </div>

        <div v-else class="grid gap-3 sm:grid-cols-2">
            <div
                v-for="contact in contacts"
                :key="contact.public_id"
                class="rounded-md border p-4"
            >
                <p class="font-medium">{{ contact.name }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ contact.category }} · {{ contact.phone }}
                </p>
                <p
                    v-if="contact.address"
                    class="mt-1 text-xs text-muted-foreground"
                >
                    {{ contact.address }}
                </p>
            </div>
        </div>
    </div>
</template>
