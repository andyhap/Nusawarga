<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Pin, Settings2 } from '@lucide/vue';
import { DateLabel, SafeHtml } from '@/components/shared';
import { Button } from '@/components/ui/button';
import type { PengumumanShowProps } from '@/types/pages/Informasi';

const props = defineProps<PengumumanShowProps>();
</script>

<template>
    <Head :title="props.announcement.title" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full justify-center gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 hover:text-slate-900 sm:w-auto"
            >
                <Link href="/">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </Link>
            </Button>

            <Button
                v-if="props.can.manage"
                as-child
                variant="outline"
                class="min-h-11 w-full justify-center gap-2 rounded-xl border-emerald-200 bg-[#ECFDF5] px-4 text-[#047857] hover:bg-[#D1FAE5] hover:text-[#065F46] sm:w-auto"
            >
                <Link href="/pengurus/pengumuman">
                    <Settings2 class="size-4" aria-hidden="true" />
                    <span>Kelola Pengumuman</span>
                </Link>
            </Button>
        </div>

        <article
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-8"
        >
            <div
                v-if="
                    props.announcement.is_pinned ||
                    props.announcement.status !== 'aktif'
                "
                class="mb-4 flex flex-wrap items-center gap-2"
            >
                <span
                    v-if="props.announcement.is_pinned"
                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-[#ECFDF5] px-3 py-1 text-xs font-semibold text-[#047857]"
                >
                    <Pin class="size-3.5" aria-hidden="true" />
                    <span>Disematkan</span>
                </span>

                <span
                    v-if="props.announcement.status === 'terjadwal'"
                    class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"
                >
                    Terjadwal
                </span>

                <span
                    v-else-if="props.announcement.status === 'kedaluwarsa'"
                    class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                >
                    Kedaluwarsa
                </span>
            </div>

            <h1
                class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
            >
                {{ props.announcement.title }}
            </h1>

            <div
                class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-slate-100 pb-4 text-xs text-slate-600 sm:text-sm"
            >
                <p>
                    Diterbitkan:
                    <DateLabel
                        :value="props.announcement.published_at"
                        show-time
                        class="font-medium text-slate-800"
                    />
                </p>

                <p v-if="props.announcement.expires_at">
                    Berlaku hingga:
                    <DateLabel
                        :value="props.announcement.expires_at"
                        show-time
                        class="font-medium text-slate-800"
                    />
                </p>
            </div>

            <div
                v-if="props.announcement.image_url"
                class="mt-6 aspect-[16/9] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
            >
                <img
                    :src="props.announcement.image_url"
                    :alt="props.announcement.title"
                    loading="lazy"
                    class="h-full w-full object-cover"
                />
            </div>

            <SafeHtml :html="props.announcement.body_html" class="mt-6" />
        </article>
    </div>
</template>
