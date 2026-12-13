<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    FileText,
    MapPin,
    Megaphone,
    PieChart,
    Pin,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { DateLabel, EmptyState } from '@/components/shared';
import { Button } from '@/components/ui/button';
import type { BerandaProps } from '@/types/pages/Informasi';

const props = defineProps<BerandaProps>();

const page = usePage();

const greetingName = computed(
    () => page.props.auth.user?.display_name?.trim() || 'Warga',
);

const rtLabel = computed(
    () => page.props.app?.rt_label ?? 'RT 66 Sangatta Utara',
);

const shortcuts = [
    {
        label: 'Surat Saya',
        href: '/surat',
        icon: FileText,
    },
    {
        label: 'Iuran Saya',
        href: '/iuran',
        icon: Wallet,
    },
    {
        label: 'Keluarga Saya',
        href: '/keluarga',
        icon: Users,
    },
    {
        label: 'Laporan Kas',
        href: '/laporan-kas',
        icon: PieChart,
    },
] as const;

const hasPagination = computed(
    () =>
        props.announcements.meta.last_page > 1 ||
        props.announcements.links.prev !== null ||
        props.announcements.links.next !== null,
);

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Beranda" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <h1
                        class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                    >
                        Selamat datang, {{ greetingName }}
                    </h1>
                    <p class="text-sm leading-relaxed text-slate-600">
                        Portal informasi dan layanan warga {{ rtLabel }}. Pantau
                        pengumuman resmi, jadwal kegiatan, serta ringkasan
                        keperluan keluarga Anda di sini.
                    </p>
                </div>

                <div class="grid shrink-0 gap-3 sm:grid-cols-2 lg:w-[26rem]">
                    <Link
                        href="/surat"
                        class="flex min-h-11 flex-col justify-between rounded-xl border p-4 transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        :class="
                            props.summary.document_attention_count > 0
                                ? 'border-amber-200 bg-amber-50/70 hover:bg-amber-50'
                                : 'border-slate-200 bg-slate-50 hover:bg-slate-100'
                        "
                    >
                        <span
                            class="text-xs font-medium"
                            :class="
                                props.summary.document_attention_count > 0
                                    ? 'text-amber-900'
                                    : 'text-slate-600'
                            "
                        >
                            Surat Perlu Perhatian
                        </span>
                        <div
                            class="mt-2 flex items-baseline justify-between gap-2"
                        >
                            <span
                                class="text-2xl font-bold tabular-nums"
                                :class="
                                    props.summary.document_attention_count > 0
                                        ? 'text-amber-900'
                                        : 'text-slate-900'
                                "
                            >
                                {{ props.summary.document_attention_count }}
                            </span>
                            <span class="text-xs font-semibold text-[#047857]">
                                Lihat Surat
                            </span>
                        </div>
                    </Link>

                    <Link
                        href="/kegiatan"
                        class="flex min-h-11 flex-col justify-between rounded-xl border border-slate-200 bg-slate-50 p-4 transition-colors hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        <span class="text-xs font-medium text-slate-600">
                            Kegiatan Mendatang
                        </span>
                        <div
                            class="mt-2 flex items-baseline justify-between gap-2"
                        >
                            <span
                                class="text-2xl font-bold text-[#047857] tabular-nums"
                            >
                                {{ props.summary.upcoming_events_count }}
                            </span>
                            <span class="text-xs font-semibold text-[#047857]">
                                Lihat Jadwal
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <nav
                aria-label="Pintasan layanan warga"
                class="mt-5 grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4 sm:grid-cols-4"
            >
                <Link
                    v-for="item in shortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-11 items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5] hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    <component
                        :is="item.icon"
                        class="size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 truncate">{{ item.label }}</span>
                </Link>
            </nav>
        </header>

        <div class="grid items-start gap-6 lg:grid-cols-12">
            <section
                aria-labelledby="announcements-heading"
                class="space-y-4 lg:col-span-8"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2
                        id="announcements-heading"
                        class="text-lg font-semibold text-slate-900"
                    >
                        Pengumuman RT
                    </h2>
                    <span
                        v-if="props.announcements.meta.total > 0"
                        class="text-xs font-medium text-slate-600 tabular-nums"
                    >
                        {{ props.announcements.meta.total }} pengumuman aktif
                    </span>
                </div>

                <EmptyState
                    v-if="props.announcements.data.length === 0"
                    :icon="Megaphone"
                    title="Belum ada pengumuman aktif"
                    description="Pengumuman resmi dari pengurus RT akan tampil di halaman ini saat sudah diterbitkan."
                />

                <template v-else>
                    <ul class="space-y-4">
                        <li
                            v-for="item in props.announcements.data"
                            :key="item.public_id"
                        >
                            <article
                                class="rounded-2xl border p-4 transition-colors sm:p-5"
                                :class="
                                    item.is_pinned
                                        ? 'border-emerald-200 bg-[#ECFDF5]'
                                        : 'border-slate-200 bg-white'
                                "
                            >
                                <div
                                    class="flex flex-col gap-4 sm:flex-row sm:items-start"
                                >
                                    <Link
                                        v-if="item.image_url"
                                        :href="`/pengumuman/${item.public_id}`"
                                        class="block aspect-[16/9] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-52 sm:shrink-0"
                                    >
                                        <img
                                            :src="item.image_url"
                                            :alt="item.title"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        />
                                    </Link>

                                    <div class="min-w-0 flex-1 space-y-2">
                                        <div
                                            v-if="item.is_pinned"
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-white px-2.5 py-0.5 text-xs font-semibold text-[#047857]"
                                            >
                                                <Pin
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                <span>Disematkan</span>
                                            </span>
                                        </div>

                                        <h3
                                            class="text-base leading-snug font-semibold break-words text-slate-900 sm:text-lg"
                                        >
                                            <Link
                                                :href="`/pengumuman/${item.public_id}`"
                                                class="rounded-sm hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                                            >
                                                {{ item.title }}
                                            </Link>
                                        </h3>

                                        <p
                                            class="text-sm leading-relaxed break-words text-slate-700"
                                        >
                                            {{ item.excerpt }}
                                        </p>

                                        <div
                                            class="flex flex-wrap items-center justify-between gap-2 pt-1"
                                        >
                                            <p class="text-xs text-slate-600">
                                                <DateLabel
                                                    :value="item.published_at"
                                                />
                                            </p>

                                            <Link
                                                :href="`/pengumuman/${item.public_id}`"
                                                class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#047857] transition-colors hover:bg-emerald-100/70 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                                            >
                                                Baca selengkapnya
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </li>
                    </ul>

                    <div
                        v-if="hasPagination"
                        class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs text-slate-600 sm:text-sm">
                            Menampilkan halaman
                            {{ props.announcements.meta.current_page }} dari
                            {{ props.announcements.meta.last_page }} ({{
                                props.announcements.meta.total
                            }}
                            pengumuman)
                        </p>

                        <div class="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!props.announcements.links.prev"
                                @click="
                                    goToPage(props.announcements.links.prev)
                                "
                            >
                                <ChevronLeft
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>Sebelumnya</span>
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!props.announcements.links.next"
                                @click="
                                    goToPage(props.announcements.links.next)
                                "
                            >
                                <span>Berikutnya</span>
                                <ChevronRight
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </Button>
                        </div>
                    </div>
                </template>
            </section>

            <aside
                aria-labelledby="upcoming-events-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="upcoming-events-heading"
                        class="text-base font-semibold text-slate-900"
                    >
                        Kegiatan Terdekat
                    </h2>

                    <Link
                        href="/kegiatan"
                        class="inline-flex min-h-11 items-center rounded-xl px-2.5 text-sm font-semibold text-[#047857] hover:bg-[#ECFDF5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        Semua
                    </Link>
                </div>

                <p
                    v-if="props.upcoming_events.length === 0"
                    class="mt-3 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-600"
                >
                    Belum ada agenda kegiatan mendatang dalam waktu dekat.
                </p>

                <ul v-else class="mt-3 space-y-2.5">
                    <li
                        v-for="event in props.upcoming_events"
                        :key="event.public_id"
                    >
                        <Link
                            :href="`/kegiatan/${event.public_id}`"
                            class="block min-h-11 space-y-1.5 rounded-xl border border-slate-200 bg-white p-3.5 transition-colors hover:border-emerald-200 hover:bg-[#ECFDF5]/60 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ event.title }}
                            </p>

                            <p
                                class="flex items-start gap-1.5 text-xs text-slate-600"
                            >
                                <CalendarDays
                                    class="mt-0.5 size-3.5 shrink-0 text-[#047857]"
                                    aria-hidden="true"
                                />
                                <DateLabel
                                    :value="event.starts_at"
                                    show-time
                                    class="min-w-0 break-words"
                                />
                            </p>

                            <p
                                class="flex items-start gap-1.5 text-xs text-slate-600"
                            >
                                <MapPin
                                    class="mt-0.5 size-3.5 shrink-0 text-slate-500"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 break-words">{{
                                    event.location
                                }}</span>
                            </p>
                        </Link>
                    </li>
                </ul>
            </aside>
        </div>
    </div>
</template>
