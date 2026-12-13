<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Home, LayoutDashboard } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const page = usePage();

const rtLabel = computed(
    () => page.props.app?.rt_label ?? 'RT 66 Sangatta Utara',
);

const canOpenKetuaDashboard = computed(
    () =>
        Array.isArray(page.props.nav?.items) &&
        page.props.nav.items.includes('dashboard'),
);
</script>

<template>
    <Head title="Beranda" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <section
            class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8"
        >
            <div class="max-w-xl space-y-2">
                <p class="text-sm font-medium text-[#047857]">
                    Nusawarga - {{ rtLabel }}
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Layanan Warga Kini Tersedia di Beranda
                </h1>
                <p class="text-sm leading-relaxed text-slate-600 sm:text-base">
                    Pengumuman terbaru, jadwal kegiatan, dan ringkasan layanan
                    keluarga Anda kini ditampilkan langsung di halaman Beranda
                    Warga.
                </p>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <Button
                    as-child
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                >
                    <Link href="/">
                        <Home class="size-4" aria-hidden="true" />
                        <span>Buka Beranda Warga</span>
                    </Link>
                </Button>

                <Button
                    v-if="canOpenKetuaDashboard"
                    as-child
                    variant="outline"
                    class="min-h-11 w-full gap-2 rounded-xl border-slate-200 bg-white px-5 text-slate-800 hover:bg-slate-50 hover:text-slate-900 sm:w-auto"
                >
                    <Link href="/pengurus/dashboard">
                        <LayoutDashboard class="size-4" aria-hidden="true" />
                        <span>Buka Dashboard Ketua RT</span>
                    </Link>
                </Button>
            </div>
        </section>
    </div>
</template>
