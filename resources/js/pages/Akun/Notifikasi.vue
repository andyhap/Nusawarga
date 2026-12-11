<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { AkunNotifikasiProps } from '@/types/pages/Akun';

defineProps<AkunNotifikasiProps>();

function markAsRead(id: string): void {
    router.post(`/notifikasi/${id}/dibaca`, {}, { preserveScroll: true });
}

function markAllAsRead(): void {
    router.post('/notifikasi/dibaca-semua', {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Notifikasi" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Notifikasi</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ unread_count }} notifikasi belum dibaca.
                </p>
            </div>

            <Button
                v-if="can.mark_all_read"
                type="button"
                variant="outline"
                @click="markAllAsRead"
            >
                Tandai Semua Dibaca
            </Button>
        </div>

        <div
            v-if="notifications.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada notifikasi.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="item in notifications.data"
                :key="item.id"
                class="flex flex-col gap-2 rounded-md border p-4"
                :class="{
                    'border-emerald-300 bg-emerald-50/50': !item.is_read,
                }"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ item.title }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ item.body }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ item.created_at }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Link
                            v-if="item.url"
                            :href="item.url"
                            class="text-sm font-medium text-emerald-700 underline"
                        >
                            Lihat
                        </Link>
                        <Button
                            v-if="!item.is_read"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="markAsRead(item.id)"
                        >
                            Tandai Dibaca
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
