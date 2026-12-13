<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { dashboard, home } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <h1 class="text-lg font-semibold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-600">
                Ringkasan layanan dan informasi warga tersedia di halaman
                beranda.
            </p>
            <div class="mt-4">
                <Button as-child>
                    <Link :href="home()">Buka Beranda</Link>
                </Button>
            </div>
        </div>
    </div>
</template>
