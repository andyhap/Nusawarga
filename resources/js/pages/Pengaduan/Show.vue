<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Clock,
    Eye,
    MapPin,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { DateLabel, EmptyState, StatusBadge } from '@/components/shared';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { index as indexPengaduan } from '@/routes/pengaduan';
import type {
    ComplaintCategory,
    PengaduanShowProps,
    ResidentComplaintUpdateItem,
} from '@/types/pages/Pengaduan';

interface PreviewPhotoItem {
    url: string;
    alt: string;
    caption: string;
    width: number | null;
    height: number | null;
}

const CATEGORY_LABELS: Record<ComplaintCategory, string> = {
    kebersihan: 'Kebersihan',
    keamanan: 'Keamanan',
    infrastruktur: 'Infrastruktur',
    sosial: 'Sosial',
    lainnya: 'Lainnya',
};

const props = defineProps<PengaduanShowProps>();

const previewOpen = ref(false);
const previewItems = ref<PreviewPhotoItem[]>([]);
const previewIndex = ref(0);

const activePreviewPhoto = computed<PreviewPhotoItem | null>(
    () => previewItems.value[previewIndex.value] ?? null,
);

const hasUpdatedTimestamp = computed(
    () =>
        props.complaint.updated_at !== null &&
        props.complaint.updated_at !== props.complaint.created_at,
);

function categoryLabel(category: ComplaintCategory): string {
    return CATEGORY_LABELS[category] ?? category;
}

function detachPreviewKeydown(): void {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handlePreviewKeydown);
    }
}

function attachPreviewKeydown(): void {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handlePreviewKeydown);
        window.addEventListener('keydown', handlePreviewKeydown);
    }
}

function openPreview(items: PreviewPhotoItem[], initialIndex: number): void {
    if (items.length === 0) {
        return;
    }

    previewItems.value = items;
    previewIndex.value = Math.min(Math.max(0, initialIndex), items.length - 1);
    previewOpen.value = true;
    attachPreviewKeydown();
}

function closePreview(): void {
    previewOpen.value = false;
    detachPreviewKeydown();
}

function handlePreviewOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        closePreview();

        return;
    }

    previewOpen.value = true;
    attachPreviewKeydown();
}

function showPreviousPhoto(): void {
    if (previewItems.value.length <= 1) {
        return;
    }

    previewIndex.value =
        (previewIndex.value - 1 + previewItems.value.length) %
        previewItems.value.length;
}

function showNextPhoto(): void {
    if (previewItems.value.length <= 1) {
        return;
    }

    previewIndex.value = (previewIndex.value + 1) % previewItems.value.length;
}

function handlePreviewKeydown(event: KeyboardEvent): void {
    if (!previewOpen.value) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showPreviousPhoto();

        return;
    }

    if (event.key === 'ArrowRight') {
        event.preventDefault();
        showNextPhoto();

        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closePreview();
    }
}

function openReportPhotoPreview(index: number): void {
    const items = props.complaint.photos.map((photo, idx) => ({
        url: photo.url,
        alt: photo.original_name || `Foto laporan ${idx + 1}`,
        caption: `Foto laporan ${idx + 1} - ${photo.original_name || 'Lampiran'}`,
        width: photo.width,
        height: photo.height,
    }));

    openPreview(items, index);
}

function openUpdatePhotoPreview(update: ResidentComplaintUpdateItem): void {
    const updatesWithPhotos = props.complaint.updates.filter(
        (
            item,
        ): item is ResidentComplaintUpdateItem & {
            photo: NonNullable<ResidentComplaintUpdateItem['photo']>;
        } => item.photo !== null,
    );

    const items = updatesWithPhotos.map((item) => ({
        url: item.photo.url,
        alt:
            item.photo.original_name ||
            `Foto penyelesaian oleh ${item.actor_label}`,
        caption: `Foto penyelesaian oleh ${item.actor_label}`,
        width: item.photo.width,
        height: item.photo.height,
    }));

    const targetIndex = updatesWithPhotos.findIndex(
        (item) => item.public_id === update.public_id,
    );

    openPreview(items, Math.max(0, targetIndex));
}

onBeforeUnmount(() => {
    detachPreviewKeydown();
});
</script>

<template>
    <Head :title="props.complaint.title" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <div>
            <Link
                :href="indexPengaduan().url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Pengaduan</span>
            </Link>
        </div>

        <article
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <header class="space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                    >
                        {{ categoryLabel(props.complaint.category) }}
                    </span>

                    <StatusBadge
                        module="pengaduan"
                        :status="props.complaint.status"
                    />

                    <span
                        v-if="props.complaint.is_public"
                        class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                    >
                        Publik
                    </span>
                </div>

                <h1
                    class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
                >
                    {{ props.complaint.title }}
                </h1>

                <dl
                    class="flex flex-col gap-2 text-xs text-slate-600 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-5 sm:text-sm"
                >
                    <div class="flex items-start gap-1.5">
                        <dt class="sr-only">Lokasi kejadian</dt>
                        <MapPin
                            class="mt-0.5 size-4 shrink-0 text-[#047857]"
                            aria-hidden="true"
                        />
                        <dd class="min-w-0 break-words text-slate-700">
                            {{ props.complaint.location }}
                        </dd>
                    </div>

                    <div class="flex items-start gap-1.5">
                        <dt class="sr-only">Waktu dilaporkan</dt>
                        <CalendarDays
                            class="mt-0.5 size-4 shrink-0 text-slate-500"
                            aria-hidden="true"
                        />
                        <dd class="min-w-0">
                            Dilaporkan
                            <DateLabel
                                :value="props.complaint.created_at"
                                show-time
                                class="font-medium text-slate-800"
                            />
                        </dd>
                    </div>

                    <div
                        v-if="hasUpdatedTimestamp"
                        class="flex items-start gap-1.5"
                    >
                        <dt class="sr-only">Terakhir diperbarui</dt>
                        <Clock
                            class="mt-0.5 size-4 shrink-0 text-slate-500"
                            aria-hidden="true"
                        />
                        <dd class="min-w-0">
                            Diperbarui
                            <DateLabel
                                :value="props.complaint.updated_at"
                                show-time
                                class="font-medium text-slate-800"
                            />
                        </dd>
                    </div>
                </dl>
            </header>

            <div class="space-y-2 border-t border-slate-100 pt-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    Uraian Laporan
                </h2>
                <p
                    class="text-sm leading-relaxed break-words whitespace-pre-line text-slate-700 sm:text-base"
                >
                    {{ props.complaint.description }}
                </p>
            </div>
        </article>

        <section
            aria-labelledby="complaint-photos-heading"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div class="flex items-center justify-between gap-2">
                <h2
                    id="complaint-photos-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Foto Laporan
                </h2>
                <span
                    v-if="props.complaint.photos.length > 0"
                    class="text-xs font-medium text-slate-600 tabular-nums"
                >
                    {{ props.complaint.photos.length }} foto
                </span>
            </div>

            <p
                v-if="props.complaint.photos.length === 0"
                class="text-sm text-slate-600"
            >
                Tidak ada foto yang dilampirkan pada pengaduan ini.
            </p>

            <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <button
                    v-for="(photo, index) in props.complaint.photos"
                    :key="photo.public_id"
                    type="button"
                    :aria-label="`Perbesar foto laporan ${index + 1}`"
                    class="group relative aspect-[4/3] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 text-left transition-colors hover:border-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    @click="openReportPhotoPreview(index)"
                >
                    <img
                        :src="photo.url"
                        :alt="
                            photo.original_name || `Foto laporan ${index + 1}`
                        "
                        :width="photo.width ?? undefined"
                        :height="photo.height ?? undefined"
                        loading="lazy"
                        class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.02]"
                    />
                    <span
                        class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-lg bg-slate-900/75 px-2 py-1 text-[11px] font-medium text-white"
                    >
                        <Eye class="size-3" aria-hidden="true" />
                        <span>Lihat</span>
                    </span>
                </button>
            </div>
        </section>

        <section
            aria-labelledby="complaint-updates-heading"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div class="space-y-1">
                <h2
                    id="complaint-updates-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Riwayat Tanggapan
                </h2>
                <p class="text-xs text-slate-600 sm:text-sm">
                    Catatan tindak lanjut dari pengurus RT ditampilkan secara
                    kronologis.
                </p>
            </div>

            <EmptyState
                v-if="props.complaint.updates.length === 0"
                title="Belum ada tanggapan pengurus"
                description="Pengaduan Anda sudah masuk ke antrian pengurus RT dan menunggu peninjauan lebih lanjut."
            />

            <ol
                v-else
                class="relative space-y-5 border-l-2 border-slate-200 pl-5"
            >
                <li
                    v-for="(update, index) in props.complaint.updates"
                    :key="update.public_id"
                    class="relative space-y-2"
                >
                    <span
                        class="absolute top-1.5 -left-[1.6875rem] flex size-3.5 items-center justify-center rounded-full border-2 border-white"
                        :class="
                            index === props.complaint.updates.length - 1
                                ? 'bg-[#047857]'
                                : 'bg-slate-400'
                        "
                        aria-hidden="true"
                    />

                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            module="pengaduan"
                            :status="update.from_status"
                        />
                        <ArrowRight
                            class="size-3.5 shrink-0 text-slate-400"
                            aria-hidden="true"
                        />
                        <span class="sr-only">menjadi</span>
                        <StatusBadge
                            module="pengaduan"
                            :status="update.to_status"
                        />
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600"
                    >
                        <span class="font-medium text-slate-800">
                            Oleh: {{ update.actor_label }}
                        </span>
                        <DateLabel :value="update.created_at" show-time />
                    </div>

                    <p
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm leading-relaxed break-words whitespace-pre-line text-slate-800"
                    >
                        {{ update.response }}
                    </p>

                    <div v-if="update.photo" class="pt-1">
                        <button
                            type="button"
                            :aria-label="`Perbesar foto penyelesaian oleh ${update.actor_label}`"
                            class="group inline-flex flex-col items-start gap-1.5 rounded-xl text-left focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            @click="openUpdatePhotoPreview(update)"
                        >
                            <div
                                class="aspect-[4/3] w-48 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 transition-colors group-hover:border-[#047857] sm:w-56"
                            >
                                <img
                                    :src="update.photo.url"
                                    :alt="
                                        update.photo.original_name ||
                                        `Foto penyelesaian oleh ${update.actor_label}`
                                    "
                                    :width="update.photo.width ?? undefined"
                                    :height="update.photo.height ?? undefined"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 text-xs font-medium text-[#047857] group-hover:underline"
                            >
                                <Eye class="size-3.5" aria-hidden="true" />
                                <span>Perbesar foto penyelesaian</span>
                            </span>
                        </button>
                    </div>
                </li>
            </ol>
        </section>

        <Dialog :open="previewOpen" @update:open="handlePreviewOpenChange">
            <DialogContent
                class="max-h-[92dvh] overflow-y-auto p-4 sm:max-w-3xl sm:p-6"
            >
                <DialogHeader class="pr-8">
                    <DialogTitle class="text-slate-900">
                        Pratinjau Foto
                    </DialogTitle>
                    <DialogDescription
                        v-if="activePreviewPhoto"
                        class="text-slate-600"
                    >
                        {{ activePreviewPhoto.caption }} ({{
                            previewIndex + 1
                        }}
                        dari {{ previewItems.length }})
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="activePreviewPhoto"
                    class="aspect-[4/3] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
                >
                    <img
                        :src="activePreviewPhoto.url"
                        :alt="activePreviewPhoto.alt"
                        :width="activePreviewPhoto.width ?? undefined"
                        :height="activePreviewPhoto.height ?? undefined"
                        loading="lazy"
                        class="h-full w-full object-contain"
                    />
                </div>

                <DialogFooter
                    class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        v-if="previewItems.length > 1"
                        class="flex items-center gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            @click="showPreviousPhoto"
                        >
                            <ChevronLeft class="size-4" aria-hidden="true" />
                            <span>Sebelumnya</span>
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            @click="showNextPhoto"
                        >
                            <span>Berikutnya</span>
                            <ChevronRight class="size-4" aria-hidden="true" />
                        </Button>
                    </div>

                    <Button
                        type="button"
                        variant="secondary"
                        class="min-h-11 w-full rounded-xl sm:ml-auto sm:w-auto"
                        @click="closePreview"
                    >
                        Tutup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
