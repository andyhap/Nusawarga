<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const props = defineProps<{
    status: 403 | 404 | 500 | 503;
}>();

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Akses ditolak',
        description: 'Anda tidak memiliki izin untuk membuka halaman ini.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description: 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
    },
    500: {
        title: 'Terjadi kesalahan',
        description: 'Ada masalah di server. Silakan coba beberapa saat lagi.',
    },
    503: {
        title: 'Sedang dalam pemeliharaan',
        description:
            'Layanan sementara tidak tersedia. Silakan coba lagi nanti.',
    },
};

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="message.title" />

    <main
        class="flex min-h-svh flex-col items-center justify-center gap-4 bg-background p-6 text-center"
    >
        <p class="text-sm font-medium text-muted-foreground">{{ status }}</p>
        <h1 class="text-2xl font-semibold">{{ message.title }}</h1>
        <p class="max-w-sm text-muted-foreground">{{ message.description }}</p>
        <Button as-child>
            <Link :href="home()">Kembali ke Beranda</Link>
        </Button>
    </main>
</template>
