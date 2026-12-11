<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { PengurusWhatsAppIndexProps } from '@/types/pages/Dokumen';

defineProps<PengurusWhatsAppIndexProps>();

function resendMessage(publicId: string): void {
    router.post(
        `/pengurus/whatsapp/${publicId}/kirim-ulang`,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Log WhatsApp" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Log WhatsApp</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Antri: {{ status_counts.queued }} · Terkirim:
                {{ status_counts.sent }} · Gagal: {{ status_counts.failed }}
            </p>
        </div>

        <div
            v-if="messages.data.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada log pesan WhatsApp.
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="msg in messages.data"
                :key="msg.public_id"
                class="flex flex-col gap-2 rounded-md border p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ msg.household_label }} ({{
                                msg.to_number ?? 'Nomor kosong'
                            }})
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ msg.template_key }} · Status: {{ msg.status }} ·
                            Percobaan: {{ msg.attempts }} · {{ msg.created_at }}
                        </p>
                        <p class="mt-2 text-sm whitespace-pre-line">
                            {{ msg.body }}
                        </p>
                        <p
                            v-if="msg.last_error"
                            class="mt-1 text-xs text-red-600"
                        >
                            Error terakhir: {{ msg.last_error }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Link
                            v-if="msg.related_url"
                            :href="msg.related_url"
                            class="text-sm font-medium text-emerald-700 underline"
                        >
                            Detail Surat
                        </Link>
                        <Button
                            v-if="msg.can.resend"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="resendMessage(msg.public_id)"
                        >
                            Kirim Ulang
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
