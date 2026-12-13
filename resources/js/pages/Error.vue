<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, FileQuestion, ShieldAlert, Wrench } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const props = defineProps<{
    status: 403 | 404 | 500 | 503;
}>();

interface ErrorMeta {
    title: string;
    description: string;
    icon: Component;
    badgeClass: string;
    iconWrapClass: string;
}

const messages: Record<number, ErrorMeta> = {
    403: {
        title: 'Akses ditolak',
        description:
            'Anda tidak memiliki izin untuk membuka halaman ini. Silakan kembali ke beranda.',
        icon: ShieldAlert,
        badgeClass: 'bg-red-100 text-red-700 border-red-200',
        iconWrapClass: 'bg-red-50 text-red-700',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description:
            'Halaman atau data yang Anda cari tidak tersedia atau sudah dipindahkan.',
        icon: FileQuestion,
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
        iconWrapClass: 'bg-slate-100 text-slate-700',
    },
    500: {
        title: 'Terjadi kesalahan pada server',
        description:
            'Maaf, layanan sedang mengalami gangguan. Silakan coba kembali beberapa saat lagi.',
        icon: AlertTriangle,
        badgeClass: 'bg-red-100 text-red-700 border-red-200',
        iconWrapClass: 'bg-red-50 text-red-700',
    },
    503: {
        title: 'Sedang dalam pemeliharaan',
        description:
            'Sistem sedang diperbarui untuk sementara waktu. Silakan coba kembali sebentar lagi.',
        icon: Wrench,
        badgeClass: 'bg-amber-100 text-amber-800 border-amber-200',
        iconWrapClass: 'bg-amber-100 text-amber-800',
    },
};

const current = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="current.title" />

    <main
        class="flex min-h-dvh items-center justify-center bg-[#F1F5F9] p-4 sm:p-6"
    >
        <div
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xs sm:p-8"
        >
            <div
                class="mx-auto flex size-14 items-center justify-center rounded-2xl"
                :class="current.iconWrapClass"
                aria-hidden="true"
            >
                <component :is="current.icon" class="size-7" />
            </div>

            <div class="mt-4">
                <span
                    class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="current.badgeClass"
                >
                    Error {{ status }}
                </span>
            </div>

            <h1 class="mt-4 text-xl font-semibold text-slate-900 sm:text-2xl">
                {{ current.title }}
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
                {{ current.description }}
            </p>

            <div class="mt-6">
                <Button
                    as-child
                    class="min-h-11 w-full rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                >
                    <Link :href="home()">Kembali ke Beranda</Link>
                </Button>
            </div>
        </div>
    </main>
</template>
